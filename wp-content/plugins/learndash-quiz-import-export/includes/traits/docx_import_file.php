<?php

trait Quiz_Docx_Import
{
    public ZipArchive $zip;
    public DOMDocument $dom;
    public array $errors = [];
    public array $imagePaths = [];

    public array $docx_category_ids = [];
    
    public array $docx_mcqs_format_bind = [
        // '[FB]' => 'cloze_answer',
        '[FB]' => 'cloze_answer',
        '[SC]' => 'single',
        '[MC]' => 'multiple',
        '[SR]' => 'sort_answer',
        '[FC]' => 'free_answer',
        '[MX]' => 'matrix_sort_answer'
    ];

    // /[A-Z]/ will also work but will be little bit slower than hash map
    public static array $alphabats = [
        'A' => 1,
        'B' => 1,
        'C' => 1,
        'D' => 1,
        'E' => 1,
        'F' => 1,
        'G' => 1,
        'H' => 1,
        'I' => 1,
        'J' => 1,
        'K' => 1,
        'L' => 1,
        'M' => 1,
        'N' => 1,
        'O' => 1,
        'P' => 1,
        'Q' => 1,
        'R' => 1,
        'S' => 1,
        'T' => 1,
        'U' => 1,
        'V' => 1,
        'W' => 1,
        'X' => 1,
        'Y' => 1,
        'Z' => 1
    ];
    /**
     * Regex pattern for finding [P:NUM] in mcqs options:
     * /\[P:(?<num>-?(?:\d+(?:\.\d+)?|\.\d+))\](?:\s*\[(?:MC|SC|FB|FC|SR|MX)\])?\s*$/
     * @var string
     */
    // public string $point_matching_pattern = '/\[P:(?<num>(?:\d+(?:\.\d+)?|\.\d+))\](?:\s*\[(?:MC|SC|FB|FC|SR|MX)\])?\s*$/';
    // public string $point_matching_pattern = '/\[P:(?<num>-?(?:\d+(?:\.\d+)?|\.\d+))\](?:\s*\[(?:MC|SC|FB|FC|SR|MX)\])?\s*$/';
    public string $point_matching_pattern = '/\[\s*P\s*:\s*(?<num>-?(?:\d+(?:\.\d+)?|\.\d+))\s*\](?:\s*\[(?:MC|SC|FB|FC|SR|MX)\])?\s*$/';
    // public string $full_matching_pattern = '/\[FP:(?<num>-?(?:\d+(?:\.\d+)?|\.\d+))\](?:\s*\[(?:MC|SC|FB|FC|SR|MX)\])?\s*$/';
    public string $full_matching_pattern = '/\[\s*FP\s*:\s*(?<num>-?(?:\d+(?:\.\d+)?|\.\d+))\s*\](?:\s*\[(?:MC|SC|FB|FC|SR|MX)\])?\s*$/';

    public string $sqb_regex_pattern = '/\[\s*SQB\s*=\s*["“”](.*?)["“”]\s*\]/u';

    public string $default_key = 'correct_message';

    /**
     * Create the neccessary reusable objects
     * and extract the docx in xmls.
     * @param mixed $extractPath
     * @return void
     */
    public function init($extractPath)
    {
        $this->zip = new ZipArchive;
        $this->dom = new DOMDocument;


        foreach ($this->file_uploaded as $key => $value) {
            $folder_path = $key . time();

            $this->zip_dir_paths[$key] = $extractPath . '/' . $folder_path;

            $this->extractDocx($this->zip_dir_paths[$key], $value);
        }
        // exit;
    }

    public function import()
    {
        $dir_name = $this->get_dir_path();
        $this->init($dir_name);
        $this->ommlInit();
        $upload_dir = wp_upload_dir();

        $question_num_id_to_format = $this->numbering_doc(
            $this->zip_dir_paths['question_file'] . '/word/numbering.xml'
        );

        $map = $this->parseRelationships(
            $this->zip_dir_paths['question_file'],
            file_get_contents($this->zip_dir_paths['question_file'] . '/word/_rels/document.xml.rels')
            // $this->zip_dir_paths['question_file'] . '/word/numbering.xml'
        );

        $this->parseDocxToMcqs(
            file_get_contents($this->zip_dir_paths['question_file'] . '/word/document.xml'),
            $question_num_id_to_format,
            $map['imageMap'],
            $map['links'],
            $upload_dir
        );


        $answer_num_id_to_format = $this->numbering_doc(
            $this->zip_dir_paths['answer_file'] . '/word/numbering.xml'
        );
        $map = $this->parseRelationships(
            $this->zip_dir_paths['answer_file'],
            file_get_contents($this->zip_dir_paths['answer_file'] . '/word/_rels/document.xml.rels')
            // $this->zip_dir_paths['question_file'] . '/word/numbering.xml'
        );

        $this->parseDocxToAnswers(
            file_get_contents($this->zip_dir_paths['answer_file'] . '/word/document.xml'),
            $answer_num_id_to_format,
            $map['imageMap'],
            $map['links'],
            $upload_dir
        );

        // error_log(print_r($this->mcqs, true));
    }

    // public function write_log($var){

    // }
    public function extractDocx($extractPath, $file)
    {
        if (!is_dir($extractPath)) {
            wp_mkdir_p($extractPath);
            // mkdir($extractPath, 0777, true);
        }

        if ($this->zip->open($file) === true) {
            $this->zip->extractTo($extractPath . '/');
            $this->zip->close();
        } else {
            wp_send_json_error(
                [
                    'status' => 'false',
                    'message' => __('Error Opening the file', 'wn-ld-quiz-import-export')
                ]
            );
        }
    }

    /**
     * Make a map of numbers or upperletter
     * for importing docx in the word/numbering.xml
     * @param mixed $path
     * @return array
     */
    public function numbering_doc($path)
    {
        // $numberingDoc = new DOMDocument();
        $this->dom->load($path); // ✅ load file

        $xpath = new DOMXPath($this->dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $numIdToFormat = [];

        foreach ($xpath->query('//w:num') as $numNode) {
            $numId = $xpath->evaluate('string(@w:numId)', $numNode);
            $abstractNumId = $xpath->evaluate('string(w:abstractNumId/@w:val)', $numNode);

            $numIdToFormat[$numId] = [];
            $lvlNodes = $xpath->query("//w:abstractNum[@w:abstractNumId='$abstractNumId']/w:lvl");
            foreach ($lvlNodes as $lvlNode) {
                $ilvl = $xpath->evaluate('string(@w:ilvl)', $lvlNode);
                $format = $xpath->evaluate('string(w:numFmt/@w:val)', $lvlNode);
                $numIdToFormat[$numId][$ilvl] = $format;
            }
        }
        return $numIdToFormat;
    }


    public function parseRelationships($extract_path, $relsXml)
    {
        // $imageMap = [];
        $map = [
            'imageMap' => [],
            'links' => []
        ];
        // $doc = new DOMDocument();
        $this->dom->loadXML($relsXml);

        $rels = $this->dom->getElementsByTagName('Relationship');
        foreach ($rels as $rel) {
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            $type = $rel->getAttribute('Type');
            if (strpos($type, '/image') !== false) {
                // Map rId to media path
                $map['imageMap'][$id] = $extract_path . '/word/' . $target;
            }
            // 🔗 Hyperlink Relationship
            elseif (strpos($type, '/hyperlink') !== false) {
                // Usually hyperlink targets are relative (like "https://..." or external links)
                $map['links'][$id] = $target;
            }
        }

        return $map;
    }

    public function parseDocxToMcqs($xml, $numIdToFormat, &$imageMap, &$linksMap, &$upload_dir)
    {

        // error_log('Quetsion XML '.var_export($xml, true));

        $this->dom->loadXML($xml);
        $xpath = new DOMXPath($this->dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/officeDocument/2006/math');
        // $xpath->registerNamespace('w',  'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
        $xpath->registerNamespace('a',  'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('pic', 'http://schemas.openxmlformats.org/drawingml/2006/picture');
        $xpath->registerNamespace('r',  'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        $paragraphs = $xpath->query('//w:body/w:p');
        // $errors = [];
        // $destination = $upload_dir['path'];
        // $allLines = [];

        /* foreach ($paragraphs as $p) {
        $texts = $xpath->query('.//w:t', $p);
        $number = $xpath->query('.//w:numPr', $p);
        $numIdNode = $xpath->query('.//w:numPr/w:numId', $p)->item(0);
        $numId = $numIdNode ? $numIdNode->getAttribute('w:val') : null;
        // echo '<br>';
        // var_dump($numId);
        // echo '<br>';
        
        $numPr = $xpath->query('.//w:numPr', $p)->item(0);
        echo '<br>';
        var_dump($numPr);
        echo '<br>';
        $line = '';
        foreach ($texts as $t) {
            // echo $t->C14N();
            $line .= $t->nodeValue;
        }


        // var_dump($number);
        
        
        foreach($number as $n){
            var_dump($n);
            echo 'is Numbered'.'<br>';
        }
        echo 'It is a new line '. $line . '<br>';

        $trimmed = trim($line);
        if ($trimmed) {
            $allLines[] = $trimmed;
        }
    }
*/
        $questionIndex = 1;
        $letter_index = 1;
        // $mcqs = [];
        // $line_added = false;
        $mcqs_added = false;
        $single_mcq = [];

        $oldFormat = false;
        // $text = '';
        // $currentFomat = false;

        foreach ($paragraphs as $p) {

            $line = '';
            $text = '';
            // $p_styles = [];

            $numPr = $xpath->query('.//w:numPr', $p)->item(0);
            // $numPr = $xpath->query('.//w:numPr', $p)->item(0);

            foreach ($p->childNodes as $child) {
                // error_log('Main Node Name '.var_export($child->nodeName, true));
                // error_log('Main Node Value '.var_export($child->nodeValue, true));

                if ($child->nodeName === 'w:r') {

                    $this->handleRunTag($child, $line, $questionIndex, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text);
                } elseif ($child->nodeName === 'w:drawing') {
                    $this->append_drawing($child, $questionIndex, $line, $text, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $child);
                } elseif ($child->nodeName === 'w:smartTag') {

                    foreach ($child->childNodes as $smartChild) {
                        if ($smartChild->nodeName === 'w:r') {
                            $this->handleRunTag($smartChild, $line, $questionIndex, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text);
                        } elseif ($smartChild->nodeName === 'w:drawing') {
                            $this->append_drawing($smartChild, $questionIndex, $line, $text, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $smartChild);
                        } elseif ($smartChild->nodeName === 'w:pict') {
                            $this->append_pict($smartChild, $questionIndex, $line, $text, $imageMap, $upload_dir, $xpath);
                        }
                    }
                } elseif ($child->nodeName === 'w:math' || $child->nodeName === 'm:oMath' || $child->nodeName === 'm:oMathPara') {
                    $this->add_equation($line, $text, $child);
                    // Handle inline math here (less common than m:oMath)
                    //                     echo 'Math found line is ' . $line . ' <br>';
                    //                     $mathXml = $dom->saveXML($child);
                    //                     if ($mathXml) {
                    //                         $mathXml = str_replace(
                    //                             [
                    //                                 '<w:math>',
                    //                                 '</w:math>',
                    //                                 '<m:oMath>',
                    //                                 '</m:oMath>',
                    //                                 '<m:oMathPara>',
                    //                                 '</m:oMathPara>',
                    //                             ],
                    //                             [
                    //                                 '<m:oMath xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
                    //  xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">',
                    //                                 '</m:oMath>',
                    //                                 '<m:oMath xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
                    //  xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">',
                    //                                 '</m:oMath>',
                    //                                 '<m:oMath xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
                    //  xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">',
                    //                                 '</m:oMath>',
                    //                             ],
                    //                             $mathXml
                    //                         );
                    //                         echo 'Math XML: ' . htmlspecialchars($mathXml) . '<br>';
                    //                         $result = $converter->convert($mathXml);
                    //                         echo 'Equation result: ' . $result . '<br>';
                    //                         $line .= '[latex]' . $result . '[/latex]';
                    //                     }
                } else if ($child->nodeName === 'w:pict') {
                    $this->append_pict(
                        $child,
                        $questionIndex,
                        $line,
                        $text,
                        $imageMap,
                        $upload_dir,
                        $xpath
                    );
                } elseif ($child->nodeName === 'w:br') {
                    $line .= '<br>';
                    $text .= '<br>';
                } elseif ($child->nodeName === 'w:hyperlink') {

                    $rId = $child->getAttribute('r:id');
                    $link = $linksMap[$rId] ?? ''; // You need to implement this method to read relationships.xml
                    $linkText = '';

                    foreach ($child->childNodes as $linkChild) {
                        if ($linkChild->nodeName === 'w:r') {
                            $this->handleRunTag($linkChild, $linkText, $questionIndex, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text);
                            // $texts = $xpath->query('.//w:t', $linkChild);
                            // foreach ($texts as $t) {
                            //     $linkText .= $t->nodeValue;
                            // }
                        }
                    }

                    $html = '<a class="a-mcqs-docx" href="' . htmlspecialchars($link, ENT_QUOTES) . '">' . $linkText . '</a>';
                    $line .= $html;
                    $text .= $html;
                    // }

                }
                /* elseif ($child->nodeName === 'w:pPr') {

                    // ✅ Check paragraph properties for blockquote or hr
                    $ind = $xpath->query('.//w:ind', $child);
                    if ($ind->length) {
                        $line = '<blockquote>' . $line . '</blockquote>';
                    }

                    $border = $xpath->query('.//w:pBdr/w:bottom', $child);
                    if ($border->length) {
                        $line .= '<hr>';
                    }
                } */ elseif ($child->nodeName === 'w:rPr') {
                    // ✅ Detect deleted text (<del>)
                    $strike = $xpath->query('.//w:strike', $child);
                    if ($strike->length) {
                        $texts = $xpath->query('.//w:t', $child);
                        foreach ($texts as $t) {
                            $html = '<del>' . htmlspecialchars($t->nodeValue) . '</del>';
                            $line .= $html;
                            $text .= $html;
                        }
                    }
                }
            }

            // error_log( 'Final Line ' . var_export($line, true));

            $this->add_question_or_choice(
                $numPr,
                $line,
                $xpath,
                $numIdToFormat,
                $questionIndex,
                $letter_index,
                $mcqs_added,
                $single_mcq,
                $oldFormat,
                $text
                // $currentFomat
            );
        }



        $this->mcqs[] = $single_mcq;

        $this->imagePaths = [];
        // echo '<pre>';
        // print_r($allLines
        // echo '</pre>';


        // Step 3: Group into questions and choices
        // die;
        // return $this->mcqs;
    }

    public function handleRunTag(
        $child,
        &$line,
        &$questionIndex,
        &$imageMap,
        $upload_dir,
        &$xpath,
        &$numIdToFormat,
        &$numPr,
        &$text_line
    ) {

        // error_log('before handleRunTag '.var_export($line, true));

        // $is_first = true;

        foreach ($child->childNodes as $runChild) {
            if ($runChild->nodeName === 'mc:AlternateContent') {
                $found = false;
                $contentBefore = $line;
                foreach ($runChild->childNodes as $altChild) {
                    if ($altChild->nodeName === 'mc:Choice') {
                        $this->handleRunTag($altChild, $line, $questionIndex, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text_line);
                        if (trim($line) !== trim($contentBefore)) {
                            $found = true;
                            break;
                        }
                    }
                }
                if (!$found) {
                    foreach ($runChild->childNodes as $altChild) {
                        if ($altChild->nodeName === 'mc:Fallback') {
                            $this->handleRunTag($altChild, $line, $questionIndex, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text_line);
                            $found = true;
                            break;
                        }
                    }
                }
                continue;
            }
            // error_log("RunChild Nodename " . $runChild->nodeName);
            // error_log("RunChild NodeValue " . var_export($runChild->nodeValue, true));
            switch ($runChild->nodeName) {
                case 'w:t':

                    $text = $runChild->nodeValue;

                    $text_line .= $text;

                    $check_text = ltrim($text);


                    if (! (str_starts_with($check_text, '[embed]') || str_starts_with($check_text, '[/embed]') || str_starts_with($check_text, 'http')
                        || !$check_text
                    )) {
                        // $formatting = '';
                        $style = ''; // for inline CSS

                        if ($runChild->parentNode->nodeName === 'w:r') {
                            if ($runChild->parentNode->previousSibling->nodeName == 'w:pPr') {
                                foreach ($runChild->parentNode->previousSibling->childNodes as $c) {
                                    if ($c->nodeName === 'w:jc') {
                                        $direction = $c->getAttribute('w:val');
                                        $style .= 'text-align:' . $direction . ';' . (
                                            $direction == 'center'
                                            ? 'display:block;'
                                            : ''
                                        );
                                    }
                                }
                            }

                            foreach ($runChild->parentNode->childNodes as $rChild) {
                                if ($rChild->nodeName === 'w:rPr') {

                                    foreach ($rChild->childNodes as $prop) {
                                        // Handle enable/disable correctly
                                        $enabled = !$prop->hasAttribute('w:val') || $prop->getAttribute('w:val') !== '0';

                                        if ($enabled) {
                                            // Bold / Italic / Underline / Strike / Color / Font Size
                                            switch ($prop->nodeName) {
                                                case 'w:b':
                                                    $text = '<strong>' . $text . '</strong>';
                                                    break;
                                                case 'w:i':
                                                    $text = '<em>' . $text . '</em>';
                                                    break;
                                                case 'w:u':
                                                    $val = $prop->getAttribute('w:val');
                                                    if ($val !== 'none') {
                                                        $text = '<u>' . $text . '</u>';
                                                    }
                                                    break;
                                                case 'w:strike':
                                                    $text = '<s>' . $text . '</s>';
                                                    break;
                                                case 'w:color':
                                                    $color = $prop->getAttribute('w:val');
                                                    if ($color) {
                                                        $style .= 'color:' . ($color[0] == '#' ? '' : (
                                                            preg_match('/^[0-9a-fA-F]{6}$/', $color)
                                                            ? '#'
                                                            : ''
                                                        )) . $color . ';';
                                                    }
                                                    break;
                                                case 'w:highlight':
                                                case 'w:shd':
                                                    $color = $prop->getAttribute(
                                                            $prop->nodeName == 'w:shd' 
                                                            ? 'w:fill'
                                                            : 'w:val'
                                                        );
                                                    if ($color) {
                                                        $style .= 'background-color:' . ($color[0] == '#' ? '' : (
                                                            preg_match('/^[0-9a-fA-F]{6}$/', $color)
                                                            ? '#'
                                                            : ''
                                                        )) . $color . ';';
                                                    }

                                                    break;
                                                case 'w:sz':
                                                    $sz = $prop->getAttribute('w:val');
                                                    if ($sz) {
                                                        $pt = intval($sz) / 2; // convert half-points to points
                                                        $style .= "font-size:{$pt}pt;";
                                                    }
                                                    break;
                                                case 'w:vertAlign':
                                                    $val = $prop->getAttribute('w:val');
                                                    if ($val == 'superscript')
                                                        $text = '<sup>' . $text . '</sup>';
                                                    else if ($val == 'subscript')
                                                        $text = '<sub>' . $text . '</sub>';
                                                    break;
                                            }
                                        }
                                        
                                    }
                                }
                            }
                        }

                        // Apply inline styles (color & font size)
                        if (!empty($style)) {
                            $text = "<span style='{$style}'>{$text}</span>";
                        }
                    }


                    $line .= $text;
                    // error_log('Final line after handleRunTag '.var_export($line, true));
                    break;
                // $is_first = false;
                // break;

                case 'w:drawing':
                    $this->append_drawing(
                        $runChild,
                        $questionIndex,
                        $line,
                        $text_line,
                        $imageMap,
                        $upload_dir,
                        $xpath,
                        $numIdToFormat,
                        $numPr,
                        $child,
                    );
                    // $is_first = false;
                    break;

                case 'w:pict':
                    // Legacy VML drawing fallback
                    $this->append_pict(
                        $runChild,
                        $questionIndex,
                        $line,
                        $text_line,
                        $imageMap,
                        $upload_dir,
                        $xpath
                    );
                    // $is_first = false;
                    /*
                    $this->append_drawing(
                        $runChild,
                        $questionIndex,
                        $line,
                        $imageMap,
                        $upload_dir,
                        $xpath,
                        $numIdToFormat,
                        $numPr,
                        $child
                    );
                    */
                    break;

                case 'm:oMath':
                case 'm:oMathPara':
                case 'w:math':
                    $this->add_equation($line, $text_line, $runChild);
                    // $is_first = false;
                    break;

                case 'w:tab':
                    $line .= "\t";
                    $text_line .= "\t";
                    // $is_first = false;
                    break;

                case 'w:br':
                case 'w:cr': //line break
                    // error_log('line break are added from here before '.var_export($line, true));
                    $line .= "<br>";
                    $text_line .= "<br>";
                    // error_log('line break are added from here after '.var_export($line, true));
                    // $is_first = false;
                    break;

                    // You can add more cases if needed
            }
        }
    }

    private function append_pict($node, &$questionIndex, &$line, &$text_line, &$imageMap, &$upload_dir, $xpath)
    {
        // find v:imagedata inside pict
        $imagedataNodes = $xpath->query('.//*[local-name()="imagedata"]', $node);
        if ($imagedataNodes->length > 0) {
            $imagedata = $imagedataNodes->item(0);

            // r:id is the relationship ID
            $rId = $imagedata->getAttribute('r:id');

            if ($rId && isset($imageMap[$rId])) {
                $this->add_image($imageMap[$rId], $upload_dir, $questionIndex, $line, $text_line);
            }
        } else {
            $shapes = $xpath->query('.//*[local-name()="shape"] | .//*[local-name()="group"]', $node);
            if ($shapes->length > 0) {
                if (!isset($this->errors[$questionIndex])) {
                    $this->errors[$questionIndex] = [];
                }
                if (!in_array('Unsupported VML vector shapes detected', $this->errors[$questionIndex])) {
                    $this->errors[$questionIndex][] = 'Unsupported VML vector shapes detected. Please convert drawing objects to Pictures in Word.';
                }
            }
        }
    }

    public function append_drawing($drawing, $questionIndex, &$line, &$text_line, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $child)
    {
        // Find all blips in the drawing (recursive)
        $blipNodes = $xpath->query('.//a:blip | .//pic:blip', $drawing);

        if ($blipNodes->length === 0) {
            // Check for v:imagedata as well
            $pictNodes = $xpath->query('.//w:pict', $drawing);
            if ($pictNodes->length > 0) {
                foreach ($pictNodes as $pict) {
                    $this->append_pict($pict, $questionIndex, $line, $text_line, $imageMap, $upload_dir, $xpath);
                }
            } else {
                // Check if it's a Group Shape (wpg:wgp) or Shape (wps:wsp)
                $groupNodes = $xpath->query('.//wpg:wgp | .//wps:wsp', $drawing);
                if ($groupNodes->length > 0) {
                    if (!isset($this->errors[$questionIndex])) {
                        $this->errors[$questionIndex] = [];
                    }
                    // Avoid duplicate errors
                    if (!in_array('Unsupported vector shapes detected', $this->errors[$questionIndex])) {
                        $this->errors[$questionIndex][] = 'Unsupported vector shapes detected. Please convert drawing objects (Shapes/Groups) to Pictures in Word.';
                    }
                }
            }
        }

        // Find drawing-level extent as fallback
        $drawingExtent = $xpath->query('./wp:inline/wp:extent | ./wp:anchor/wp:extent', $drawing)->item(0);

        foreach ($blipNodes as $blip) {
            $width = null;
            $height = null;

            // Try to find extent specific to this blip
            $parent = $blip->parentNode;
            while ($parent && $parent !== $drawing) {
                // Check if this parent has an extent node
                $extNode = $xpath->query('.//a:ext', $parent)->item(0);
                if ($extNode) {
                    $cx = (float)$extNode->getAttribute('cx');
                    $cy = (float)$extNode->getAttribute('cy');

                    if ($cx && $cy) {
                        // Check if we are inside a group to handle coordinate scaling
                        $groupNode = $xpath->query('ancestor-or-self::wpg:wgp', $extNode)->item(0);
                        if ($groupNode) {
                            $grpSpPr = $xpath->query('.//wpg:grpSpPr', $groupNode)->item(0);
                            if ($grpSpPr) {
                                $xfrm = $xpath->query('.//a:xfrm', $grpSpPr)->item(0);
                                if ($xfrm) {
                                    $grpExt = $xpath->query('.//a:ext', $xfrm)->item(0);
                                    $grpChExt = $xpath->query('.//a:chExt', $xfrm)->item(0);
                                    if ($grpExt && $grpChExt) {
                                        $gCx = (float)$grpExt->getAttribute('cx');
                                        $gCy = (float)$grpExt->getAttribute('cy');
                                        $chCx = (float)$grpChExt->getAttribute('cx');
                                        $chCy = (float)$grpChExt->getAttribute('cy');

                                        if ($chCx > 0 && $chCy > 0) {
                                            $cx = $cx * ($gCx / $chCx);
                                            $cy = $cy * ($gCy / $chCy);
                                        }
                                    }
                                }
                            }
                        }

                        $width = round($cx / 9525);
                        $height = round($cy / 9525);

                        // If it's too small (rounding error or sliver), don't use it
                        if ($width < 5 || $height < 5) {
                            $width = null;
                            $height = null;
                        } else {
                            break;
                        }
                    }
                }
                $parent = $parent->parentNode;
            }

            // Fallback to drawing-level extent if still null
            if (($width === null || $height === null) && $drawingExtent) {
                $cx = $drawingExtent->getAttribute('cx');
                $cy = $drawingExtent->getAttribute('cy');
                if ($cx && $cy) {
                    $width = round($cx / 9525);
                    $height = round($cy / 9525);
                }
            }

            $embedId = $blip->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
            if (!$embedId) {
                $embedId = $blip->getAttribute('r:embed');
            }

            if ($embedId && isset($imageMap[$embedId])) {
                $srcRect = $xpath->query('.//a:srcRect', $blip->parentNode)->item(0);
                $crop = null;
                if ($srcRect) {
                    $crop = [
                        'l' => (float)$srcRect->getAttribute('l'),
                        't' => (float)$srcRect->getAttribute('t'),
                        'r' => (float)$srcRect->getAttribute('r'),
                        'b' => (float)$srcRect->getAttribute('b'),
                    ];
                }
                $this->add_image($imageMap[$embedId], $upload_dir, $questionIndex, $line, $text_line, $width, $height, $crop);
            }
        }
    }

    public function add_image(
        $imagePath,
        &$upload_dir,
        &$questionIndex,
        &$line,
        &$text_line,
        $width = null,
        $height = null,
        $crop = null
    ) {
        // $imagePath = $imageMap[$embedId];
        $image_name = pathinfo($imagePath, PATHINFO_FILENAME) . '-' . mt_rand(11111, 99999) . '.' . pathinfo($imagePath, PATHINFO_EXTENSION);

        // $image_base_name =  basename($imagePath);
        $image_move_path = $upload_dir['path'] . '/' . $image_name;


        $rename = false;
        if (isset($this->imagePaths[$imagePath])) {
            $image_name = $this->imagePaths[$imagePath];
            $rename = true;
        } elseif (file_exists($imagePath)) {
            $rename = rename($imagePath, $image_move_path);
        }

        if (
            !$rename
        ) {
            if (!isset($this->errors[$questionIndex]))
                $this->errors[$questionIndex] = [];
            $this->errors[$questionIndex][] = 'Error moving file at the specified path';
        } else {

            $this->imagePaths[$imagePath] = $image_name;

            // Replace in question text
            // echo 'Before adding image line is ' . $line . '<br>';
            if (empty($width) || empty($height)) {
                $width = 300;
                $height = 175;
                if (file_exists($image_move_path)) {
                    $image_info = getimagesize($image_move_path);
                    if ($image_info) {
                        $width = $image_info[0];
                        $height = $image_info[1];
                    }
                }
            }

            if ($crop) {
                // Calculate display dimensions based on crop percentages
                // Office uses percentages in 1/1000th of a percent (e.g., 50000 = 50%)
                $l = ($crop['l'] ?? 0) / 100000;
                $r = ($crop['r'] ?? 0) / 100000;
                $t = ($crop['t'] ?? 0) / 100000;
                $b = ($crop['b'] ?? 0) / 100000;

                // The extent (width/height) is the size of the VIEWPORT (the crop box), not the full image
                $visibleWidth = $width;
                $visibleHeight = $height;

                $imgStyle = sprintf(
                    'position: absolute; left: -%f%%; top: -%f%%; width: %f%%; height: %f%%; max-width: none !important;',
                    ($l / (1 - $l - $r)) * 100,
                    ($t / (1 - $t - $b)) * 100,
                    (1 / (1 - $l - $r)) * 100,
                    (1 / (1 - $t - $b)) * 100
                );

                $wrapperStyle = sprintf(
                    'position: relative; overflow: hidden; width: %dpx; height: %dpx; max-width: 100%%; margin: 0 auto;',
                    $visibleWidth,
                    $visibleHeight
                );
                $html = '<div class="docx-crop-wrapper" style="' . $wrapperStyle . '"><img class="docx-import-img docx-cropped" src="' . ($upload_dir['url'] . '/' . $image_name) . '" style="' . $imgStyle . '" /></div>';
                $line .= $html;
                $text_line .= $html;
            } else {
                // Safety check: if XML dims are tiny (<20px) but we have a valid image, drop the size constraints
                // This handles cases where Word uses a tiny placeholder size for a larger image
                if ($width < 20 || $height < 20) {
                    $line .= '<p class="docx-image-para"><img class="size-full aligncenter docx-import-img" src="' . ($upload_dir['url'] . '/' . $image_name) . '" alt="" style="max-width: 100%; height: auto !important;" /></p>';
                    $text_line .= '<p class="docx-image-para"><img class="size-full aligncenter docx-import-img" src="' . ($upload_dir['url'] . '/' . $image_name) . '" alt="" style="max-width: 100%; height: auto !important;" /></p>';
                } else {
                    $line .= '<p class="docx-image-para"><img class="size-full aligncenter docx-import-img" src="' . ($upload_dir['url'] . '/' . $image_name) . '" alt="" width="' . $width . '" height="' . $height . '" style="max-width: 100%; height: auto !important;" /></p>';
                    $text_line .= '<p class="docx-image-para"><img class="size-full aligncenter docx-import-img" src="' . ($upload_dir['url'] . '/' . $image_name) . '" alt="" width="' . $width . '" height="' . $height . '" style="max-width: 100%; height: auto !important;" /></p>';
                }
            }
        }
    }

    public function add_equation(&$line, &$text_line, $child)
    {
        // echo 'Math found line is ' . $line . ' <br>';
        $mathXml = $this->dom->saveXML($child);
        if ($mathXml) {
            $mathXml = str_replace(
                [
                    '<w:math>',
                    '</w:math>',
                    '<m:oMath>',
                    '</m:oMath>',
                    '<m:oMathPara>',
                    '</m:oMathPara>',
                ],
                [
                    '<m:oMath xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
 xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">',
                    '</m:oMath>',
                    '<m:oMath xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
 xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">',
                    '</m:oMath>',
                    '<m:oMath xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
 xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">',
                    '</m:oMath>',
                ],
                $mathXml
            );
            // echo 'Math XML: ' . htmlspecialchars($mathXml) . '<br>';
            $result = $this->convert($mathXml);

            $line .= '[latex] ' . $result . ' [/latex]';
            $text_line .= '[latex] ' . $result . ' [/latex]';
        }
    }

    public function add_question_or_choice(
        $numPr,
        $line,
        $xpath,
        &$numIdToFormat,
        &$questionIndex,
        &$letter_index,
        &$mcqs_added,
        &$single_mcq,
        &$oldFormat,
        $text #text_line
    ) {

        $trimmed = trim($line);
        $handled = false;

        if ($numPr) {
            $numId = $xpath->evaluate('string(w:numId/@w:val)', $numPr);
            $ilvl = $xpath->evaluate('string(w:ilvl/@w:val)', $numPr);
            if ($ilvl === '') $ilvl = '0';
            $format = $numIdToFormat[$numId][$ilvl] ?? null;

            if (
                $format === 'decimal'
                || (
                    !$mcqs_added
                    && (
                        $format === 'upperRoman'
                        || $format == 'lowerRoman'
                        || $format == 'bullet'
                        || $format == 'bulletText'
                    )
                )
            ) {
                $handled = true;
                $questionIndex++;
                $letter_index = 1;

                if (!$oldFormat) {
                    $this->add_old_format($oldFormat, $format);
                }

                if (!$mcqs_added) {
                    if (!isset($single_mcq['q'])) {
                        $single_mcq['q'] = '<p class="mcqs-docx-import">' . $line;
                    } else {
                        if ($format == 'decimal') {
                            if ($oldFormat == '</p>') {
                                $single_mcq['q'] .= '<br>' . $line;
                            } else {
                                $single_mcq['q'] .= $oldFormat . '<br> <p class="mcqs-docx-import">' . $line;
                                $oldFormat = '</p>';
                            }
                        } else if ($format === 'upperRoman' || $format == 'lowerRoman') {
                            if ($oldFormat == '</li></ol>') {
                                $single_mcq['q'] .= '</li><li class="docx-li">' . $line;
                            } else {
                                $single_mcq['q'] .= $oldFormat . '<br><ol class="docx-ol"><li class="docx-li">' . $line;
                                $oldFormat = '</li></ol>';
                            }
                        } else if ($format === 'bullet' || $format == 'bulletText') {
                            if ($oldFormat == '</li></ul>') {
                                $single_mcq['q'] .= '</li><li class="docx-li">' . $line;
                            } else {
                                $single_mcq['q'] .= $oldFormat . '<br><ul class="docx-ul"><li class="docx-li">' . $line;
                                $this->add_old_format($oldFormat, $format);
                                $oldFormat = '</li></ul>';
                            }
                        }
                    }
                    $this->is_fill_blank(rtrim($text), $single_mcq, $mcqs_added, $text);
                } else {
                    $mcqs_added = false;
                    $this->mcqs[] = $single_mcq;
                    $single_mcq = [
                        'q' => '<p class="mcqs-docx-import">' . $line
                    ];
                    $this->is_fill_blank(rtrim($text), $single_mcq, $mcqs_added, $text);
                }
            } elseif ($format === 'upperLetter' || $format === 'lowerLetter') {
                $handled = true;
                $numberPrefix = chr(64 + $letter_index);
                $letter_index++;
                $mcqs_added = true;
                if (!isset($single_mcq['options'])) {
                    $single_mcq['options'] = [];
                    $single_mcq['q'] = preg_replace('/(?:<br>)+$/', '', $single_mcq['q']);
                    if (!str_ends_with($single_mcq['q'], (string)$oldFormat)) {
                        $single_mcq['q'] .= $oldFormat;
                    }
                    $oldFormat = null;
                }
                if ($oldFormat) {
                    $oldFormat = null;
                }
                $single_mcq['options'][$numberPrefix] = $line;
            }
        }

        if (!$handled) {
            // error_log('Condition pass to non handle');
            if ($trimmed && !empty($single_mcq['options'])) {
                if (str_contains($trimmed, '<img')) {
                    $allOptionAreEmpty = true;
                    foreach ($single_mcq['options'] as $option) {
                        if (trim($option)) {
                            $allOptionAreEmpty = false;
                            if (str_contains($option, '<img')) {
                                $this->add_option_with_line($single_mcq, $trimmed);
                                break;
                            }
                        }
                    }
                    if ($allOptionAreEmpty) {
                        $this->add_option_with_line($single_mcq, $trimmed);
                    }
                } else {
                    $this->add_option_with_line($single_mcq, $trimmed);
                }
            } elseif ($trimmed) {

                if (empty($this->mcqs) && !isset($single_mcq['q'])) {
                    // Empty mcqs no and quiz is not event started with numpr
                    return;
                }

                $dont_add_br = false;
                if (!isset($single_mcq['q'])) {
                    $single_mcq['q'] = '<p class="mcqs-docx-import">';
                    $oldFormat = '</p>';
                } else {

                    if ($oldFormat && $oldFormat != '</p>') {
                        // might be li ol/ul
                        $single_mcq['q'] .= $oldFormat . '<p class="mcqs-docx-import">';
                        $oldFormat = '</p>';
                        $dont_add_br = true;
                    }
                }
                /*
                if (!str_ends_with($single_mcq['q'], '>')) {
                    $single_mcq['q'] .= '<br>';
                }
                */

                if (
                    !$dont_add_br
                    && !str_ends_with($single_mcq['q'], '<br>')
                    && !str_ends_with($single_mcq['q'], '</p>')
                    && !str_ends_with($single_mcq['q'], '</div>')
                    && $line[0] != ' '
                    // && !str_ends_with($single_mcq['q'], '</a>')
                ) {
                    $single_mcq['q'] .= '<br>';
                }
                $single_mcq['q'] .= $line;
                $this->is_fill_blank(rtrim($text), $single_mcq, $mcqs_added, $text);
            }
        }
    }


    public function parseDocxToAnswers($xml, &$numIdToFormat, &$imageMap, &$linksMap, &$upload_dir)
    {
        // $dom = new DOMDocument;
        $this->dom->loadXML($xml);
        $xpath = new DOMXPath($this->dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/officeDocument/2006/math');
        $xpath->registerNamespace('wp', 'http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing');
        $xpath->registerNamespace('a',  'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('pic', 'http://schemas.openxmlformats.org/drawingml/2006/picture');
        $xpath->registerNamespace('r',  'http://schemas.openxmlformats.org/officeDocument/2006/relationships');


        $paragraphs = $xpath->query('//w:body/w:p');

        $mcqs_index = 0;
        $mcqs_hint_inner_index = 1;
        // $mcqs_answers = [];
        // $line_added = false;
        $answer_added = false;
        // $single_answer = [];

        $oldMsgKey = null;
        $currentFormat = [];

        $key = $this->default_key;

        foreach ($paragraphs as $p) {

            $text = '';
            $line = '';

            $numPr = $xpath->query('.//w:numPr', $p)->item(0);

            foreach ($p->childNodes as $child) {

                if ($child->nodeName === 'w:r') {
                    $this->handleRunTag($child, $line, $mcqs_index, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text);

                    /*
                    $texts = $xpath->query('.//w:t', $child);
                    foreach ($texts as $t) {
                        // if ($line && $t->nodeValue && $t->nodeValue[0] != ' ' && $t->nodeValue[0] != '.' && $line[strlen($line) - 1] != ' ') {
                        //     $line .= ' ';
                        // }
                        $line .= $t->nodeValue;
                    }


                    // if($line){
                    $drawings = $xpath->query('.//w:drawing', $child);
                    foreach ($drawings as $drawing) {
                        $this->append_drawing($drawing, $mcqs_index, $line, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $child);
                    }
                    */
                } elseif ($child->nodeName === 'w:drawing') {
                    $this->append_drawing($child, $mcqs_index, $line, $text, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $child);
                } elseif ($child->nodeName === 'w:smartTag') {
                    // echo 'in smart tag <br>';
                    // Optional: Word sometimes wraps content in smart tags
                    foreach ($child->childNodes as $smartChild) {
                        if ($smartChild->nodeName === 'w:r') {
                            $this->handleRunTag($smartChild, $line, $mcqs_index, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text);
                        } elseif ($smartChild->nodeName === 'w:drawing') {
                            $this->append_drawing($smartChild, $mcqs_index, $line, $text, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $smartChild);
                        } elseif ($smartChild->nodeName === 'w:pict') {
                            $this->append_pict($smartChild, $mcqs_index, $line, $text, $imageMap, $upload_dir, $xpath);
                        }
                    }
                } elseif ($child->nodeName === 'w:math' || $child->nodeName === 'm:oMath' || $child->nodeName === 'm:oMathPara') {
                    $this->add_equation($line, $text, $child);
                } elseif ($child->nodeName === 'w:pict') {
                    $this->append_pict(
                        $child,
                        $mcqs_index,
                        $line,
                        $text,
                        $imageMap,
                        $upload_dir,
                        $xpath
                    );
                } elseif ($child->nodeName === 'w:br' || $child->nodeName === 'w:cr') {
                    $line .= '<br>';
                    $text .= '<br>';
                } elseif ($child->nodeName === 'w:hyperlink') {

                    $rId = $child->getAttribute('r:id');

                    $link = $linksMap[$rId] ?? ''; // You need to implement this method to read relationships.xml
                    $linkText = '';

                    foreach ($child->childNodes as $linkChild) {
                        if ($linkChild->nodeName === 'w:r') {
                            $this->handleRunTag($linkChild, $linkText, $questionIndex, $imageMap, $upload_dir, $xpath, $numIdToFormat, $numPr, $text);
                            // $texts = $xpath->query('.//w:t', $linkChild);
                            // foreach ($texts as $t) {
                            //     $linkText .= $t->nodeValue;
                            // }
                        }
                    }
                    // if ($link && $linkText) {
                    $html = '<a href="' . htmlspecialchars($link, ENT_QUOTES) . '">' . $linkText . '</a>';
                    $line .= $html;
                    $text .= $html;
                    // }

                }
                /* elseif ($child->nodeName === 'w:pPr') {

                    // ✅ Check paragraph properties for blockquote or hr
                    $ind = $xpath->query('.//w:ind', $child);
                    if ($ind->length) {
                        $line = '<blockquote>' . $line . '</blockquote>';
                    }

                    $border = $xpath->query('.//w:pBdr/w:bottom', $child);
                    if ($border->length) {
                        $line .= '<hr>';
                    }
                } */ elseif ($child->nodeName === 'w:rPr') {
                    // ✅ Detect deleted text (<del>)
                    $strike = $xpath->query('.//w:strike', $child);
                    if ($strike->length) {
                        $texts = $xpath->query('.//w:t', $child);
                        foreach ($texts as $t) {
                            $html = '<del>' . htmlspecialchars($t->nodeValue) . '</del>';
                            $line .= $html;
                            $text .= $html;
                        }
                    }
                }
                // $line .= '<br>';
                // $line = trim($line);
            }
            // $line = trim($line, '<br>');
            // error_log('Final line ' . var_export($line, true));
            $this->add_answer_or_hint(
                $numPr,
                $line,
                $xpath,
                $numIdToFormat,
                $mcqs_index,
                $mcqs_hint_inner_index,
                $answer_added,
                // $mcqs,
                $oldMsgKey,
                $currentFormat,
                $key,
                $text
            );
        }
        // error_log('Final result set with answers');
        // error_log(print_r($this->mcqs, true));

        $this->imagePaths = [];
    }

    public function verify_mcqs_questions()
    {
        // error_log(print_r($this->mcqs, true));

        $errors = [];
        $property = ['correct_message', 'incorrect_message', 'hint'];
        foreach ($this->mcqs as $index => $question) {

            if (empty($this->mcqs[$index]['correct_one'])) {
                $errors[] = __('Question no ' . ($index + 1) . ' does not have a correct answer defined for the quiz in answer docx.', 'wn-ld-quiz-import-export');
            }

            if (empty($this->mcqs[$index]['quiz_type'])) {
                $errors[] = __('Question no ' . ($index + 1) . ' does not have a quiz type set.', 'wn-ld-quiz-import-export');
            }
            //Fp

            //A. 2
            //b. 1
            //C.0
            //D. -1

            //Ascending order sorting
            //D. -1
            //C. 0
            //B. 1
            //A. 2
            // MX and fill in the blanks Fp and free choice 
            //has FP added as a value
            //
            if (
                $this->mcqs[$index]['quiz_type'] == '[SC]'
                && count($this->mcqs[$index]['correct_one']) > 1
            ) {
                $errors[] = __('Question no ' . ($index + 1) . ' is a single choice but it has multiple correct answers defined.',  'wn-ld-quiz-import-export');
            } else if (
                (
                    $this->mcqs[$index]['quiz_type'] == '[MX]'
                    || $this->mcqs[$index]['quiz_type'] == '[SR]'
                )
                && (
                    (
                        $emptyOptions = empty($this->mcqs[$index]['options'])
                    )
                    || count($this->mcqs[$index]['correct_one']) != count($this->mcqs[$index]['options'])
                )
            ) {
                $errors[] = __(
                    'Question no ' . ($index + 1) . ' is a ' . ($this->mcqs[$index]['quiz_type'] == '[MX]' ? 'Matrix Sorting' : 'Sorting') . ' quiz, ' . (
                        $emptyOptions
                        ? 'but it has no options defined.'
                        : 'but the number of options does not match the number of correct answers.'
                    ),
                    'wn-ld-quiz-import-export'
                );
            } else if (
                (
                    $this->mcqs[$index]['quiz_type'] == '[FB]'
                    || $this->mcqs[$index]['quiz_type'] == '[FC]'
                )
                && !empty($this->mcqs[$index]['options'])
                // && count($this->mcqs[$index]['correct_one']) > 1
            ) {
                $errors[] = __('Question no ' . ($index + 1) . ' is a ' . (
                    $this->mcqs[$index]['quiz_type'] == '[FB]'
                    ? 'Fill in the blank'
                    : 'Free choice'
                ) . ' but it has options defined.',  'wn-ld-quiz-import-export');
            }

            // fix the 
            foreach ($property as $key) {
                if (!empty($this->mcqs[$index][$key])) {

                    $this->mcqs[$index][$key] = trim($this->mcqs[$index][$key]);
                    /*
                    $this->mcqs[$index][$key] = preg_replace('/^(<br\s*\/?>)+|(<br\s*\/?>)+$/i', '', $this->mcqs[$index][$key]);
                    */
                    // $this->mcqs[$index][$key] = preg_replace('/<(ol|ul)\s+class="docx-\1">\s*<li\s+class="docx-li">\s*<\/li>\s*<\/\1>/i', '', $this->mcqs[$index][$key]);
                    $this->mcqs[$index][$key] = preg_replace('/<li\s+class="docx-li">\s*(?:&nbsp;|\s|<br\s*\/?>)*<\/li>/i', '', $this->mcqs[$index][$key]);
                    $this->mcqs[$index][$key] = preg_replace('/<(ol|ul)\s+class="docx-\1">\s*<\/\1>/i', '', $this->mcqs[$index][$key]);


                    /*
                    if (str_ends_with($this->mcqs[$index][$key], '<li class="docx-li">')) {
                        $this->mcqs[$index][$key] = substr($this->mcqs[$index][$key], 0, -20);
                    }

                    if (!str_contains($this->mcqs[$index][$key], '<li class="docx-li">')) {
                        $this->mcqs[$index][$key] = str_replace([
                            '<ol class="docx-ol"><br>',
                            '<ol class="docx-ol"></p>',
                            '<ul class="docx-ul"><br>',
                            '<ul class="docx-ul"></p>',
                            '<ol class="docx-ol">',
                            '<ul class="docx-ul">',
                            '</ol>',
                            '</ul>'
                        ], [
                            '<p class="docx-image-para">',
                            '<p class="docx-image-para">',
                            '<p class="docx-image-para">',
                            '<p class="docx-image-para">',
                            '<p class="docx-image-para">',
                            '<p class="docx-image-para">',
                            '</p>',
                            '</p>'
                        ], $this->mcqs[$index][$key]);

                        if (!str_ends_with($this->mcqs[$index][$key], '</p>')) {
                            $this->mcqs[$index][$key] .= '</p>';
                        }
                    } else {

                        $should_end_with = str_starts_with($this->mcqs[$index][$key], '<ol class="docx-ol">') ? '</ol>' : '</ul>';
                        if (!str_ends_with($this->mcqs[$index][$key], $should_end_with)) {

                            $this->mcqs[$index][$key] .= $should_end_with;
                        }

                        $this->mcqs[$index][$key] = str_replace([
                            '<ol class="docx-ol"><br>',
                            '<ul class="docx-ul"><br>',
                        ], [
                            '<ol class="docx-ol">',
                            '<ul class="docx-ul">'
                        ], $this->mcqs[$index][$key]);
                    }
                    */
                }
            }
        }

        // error_log(' Docx MCQs '.print_r($this->mcqs, true));

        if (!empty($errors)) {
            wp_send_json_error([
                'status' => false,
                'message' => implode('<br>', $errors)
            ]);
        }
    }

    /**
     * Summary of add_answer_or_hint
     * @param mixed $numPr
     * @param mixed $line
     * @param mixed $xpath
     * @param mixed $numIdToFormat
     * @param mixed $mcqs_index
     * @param mixed $mcqs_hint_inner_index
     * @param mixed $answer_added
     * @param array $currentFomat It needs to be a stack like array
     * @param mixed $key
     * @return void
     */
    public function add_answer_or_hint(
        $numPr,
        $line,
        $xpath,
        $numIdToFormat,
        &$mcqs_index,
        &$mcqs_hint_inner_index,
        &$answer_added,
        &$oldMsgKey = null,
        &$currentFormat = [],
        &$key = null,
        $text_line = '',
    ) {

        if (!$text_line) return;
        // error_log('text line is passed here '.$text_line);
        $text_line_trim = trim($text_line);

        // $trim = trim($line);
        $handled = false;
        
        if (
            $numPr &&
            isset($text_line_trim[0]) && isset(self::$alphabats[$text_line_trim[0]]) &&
            isset($text_line_trim[1]) && $text_line_trim[1] === '.'
        ) {
            $handled = true;
            if (isset($this->mcqs[$mcqs_index])) {
                $set_index = 0;
                if (!isset($this->mcqs[$mcqs_index]['correct_one'])) {
                    $this->mcqs[$mcqs_index]['correct_one'] = [['option' => $text_line_trim[0]]];
                    $this->mcqs[$mcqs_index]['option_values'] = [$text_line_trim];
                } else {
                    $set_index = count($this->mcqs[$mcqs_index]['correct_one']);
                    $this->mcqs[$mcqs_index]['correct_one'][$set_index] = ['option' => $text_line_trim[0]];
                    $this->mcqs[$mcqs_index]['option_values'][] = $text_line_trim;
                }

                preg_match($this->point_matching_pattern, $text_line_trim, $matches);
                if (!empty($matches)) {
                    $this->mcqs[$mcqs_index]['correct_one'][$set_index]['points'] = $matches['num'];
                }

                $quiz_type = substr($text_line_trim, -4);
                // if($)
                if (!isset($this->docx_mcqs_format_bind[$quiz_type])) {
                    $numId = $xpath->evaluate('string(w:numId/@w:val)', $numPr);
                    $ilvl = $xpath->evaluate('string(w:ilvl/@w:val)', $numPr);
                    if ($ilvl === '') $ilvl = '0';

                    $format = $numIdToFormat[$numId][$ilvl] ?? null;
                    
                    // error_log('Here auto assigning [SC] '.var_export($format, true));

                    if($format === 'decimal'){
                        $quiz_type = '[SC]';
                    }

                }

                if (isset($this->docx_mcqs_format_bind[$quiz_type])) {

                    $this->mcqs[$mcqs_index]['quiz_type'] = $quiz_type;
                    $len = count($this->mcqs[$mcqs_index]['option_values']);

                    // error_log();

                    if ($quiz_type == '[FB]' || $quiz_type == '[FC]' || $quiz_type == '[MX]') {

                        if(preg_match(
                            $this->sqb_regex_pattern, 
                            $this->mcqs[$mcqs_index]['option_values'][$len - 1], 
                            $sqb_matches
                        )){
                            
                             // Entire SQB value
                            
                            $this->add_student_category(
                                $mcqs_index,
                                $sqb_matches[1]
                            );

                            /*
                            $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = preg_replace(
                                $this->sqb_regex_pattern, 
                                '',
                                $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']
                            );
                            */

                            $this->mcqs[$mcqs_index]['option_values'][$len - 1] = preg_replace(
                                $this->sqb_regex_pattern, 
                                '',
                                $this->mcqs[$mcqs_index]['option_values'][$len - 1]
                            );
                        }

                        $temp_opts = [];
                        for ($f = 0; $f < $len; $f++) {
                            $temp_opts[$f] = [
                                'option' => ltrim(substr($this->mcqs[$mcqs_index]['option_values'][$f], 2)),
                                'alphabet' => $this->mcqs[$mcqs_index]['option_values'][$f][0]
                            ];
                            if (isset($this->mcqs[$mcqs_index]['correct_one'][$f]['points'])) {
                                $this->clean_fill_blank_option($temp_opts, $f, $quiz_type);
                                $temp_opts[$f]['points'] = $this->mcqs[$mcqs_index]['correct_one'][$f]['points'];
                                $temp_opts[$f]['option'] = rtrim(str_replace("[P:{$temp_opts[$f]['points']}]", '', $temp_opts[$f]['option']));
                            }
                        }

                        $this->clean_fill_blank_option($temp_opts, $len - 1, $quiz_type);
                        $this->mcqs[$mcqs_index]['correct_one'] = $temp_opts;
                        
                        if (($full_point = $this->add_full_point($mcqs_index, $len - 1)) !== false) {

                            $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = str_replace("[FP:{$full_point}]", '', $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']);
                            
                        }

                        /*
                        if (preg_match(
                            '/\[SM\](?=$|\s*\[)/', 
                        $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = rtrim($this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'])
                    )) {

                            $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = preg_replace('/\[SM\](?=$|\s*\[)/', '', $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']);
                            $this->mcqs[$mcqs_index]['same_message'] = true;
                        }*/

                        $option = rtrim($this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']);

                        $newOption = preg_replace('/\s*\[SM\](?=$|\s*\[)/', '', $option);

                        if ($newOption !== $option) {
                            $this->mcqs[$mcqs_index]['same_message'] = true;
                        }


                        $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = $newOption;

                    } else {
                          if(preg_match(
                            $this->sqb_regex_pattern, 
                            $this->mcqs[$mcqs_index]['option_values'][$len - 1], 
                            $sqb_matches
                        )){

                        //  error_log('New Option before match '.var_export($this->mcqs[$mcqs_index]['option_values'][$len - 1], true));
                             // Entire SQB value
                            
                            $this->add_student_category(
                                $mcqs_index,
                                $sqb_matches[1]
                            );

                            $this->mcqs[$mcqs_index]['option_values'][$len - 1] = preg_replace(
                                $this->sqb_regex_pattern, 
                                '',
                                $this->mcqs[$mcqs_index]['option_values'][$len - 1]
                            );
                        }

                        $this->add_full_point($mcqs_index, $len - 1);

                        if (preg_match('/\[SM\](?=$|\s*\[)/', $this->mcqs[$mcqs_index]['option_values'][$len - 1])) {
                            $this->mcqs[$mcqs_index]['same_message'] = true;
                        }

                    
                      

                        if ($quiz_type != '[SR]') {

                            $option_len = count($this->mcqs[$mcqs_index]['option_values']);

                            for ($i = 0; $i < $option_len; $i++) {
                                if (preg_match('/\[IA\](?=$|\s*\[)/', $this->mcqs[$mcqs_index]['option_values'][$i])) {
                                    $this->mcqs[$mcqs_index]['correct_one'][$i]['incorrect_answer'] = true;
                                }
                            }
                        }
                    }


                    unset($this->mcqs[$mcqs_index]['option_values']);

                    $this->mcqs[$mcqs_index]['q'] = preg_replace('/(?:<br>)+$/', '', $this->mcqs[$mcqs_index]['q']);

                    if ($oldMsgKey) {
                        $this->add_remaining_tags($currentFormat, $mcqs_index, $oldMsgKey);
                        $oldMsgKey = null;
                    }
                    $answer_added = true;
                    $mcqs_hint_inner_index = 1;
                    $mcqs_index++;
                    $key = $this->default_key;
                    $currentFormat = [];
                }
                /*else{
                    error_log('Quiz type index '.var_export($mcqs_index, true));
                    error_log('Quiz type is not set for '.var_export($this->mcqs[$mcqs_index], true));
                }
                */
            }
        }else{
            if($numPr){
                $numId = $xpath->evaluate('string(w:numId/@w:val)', $numPr);
                $ilvl = $xpath->evaluate('string(w:ilvl/@w:val)', $numPr);
                if ($ilvl === '') $ilvl = '0';

                $format = $numIdToFormat[$numId][$ilvl] ?? null;

                if($format === 'decimal' && !empty($text_line_trim)){
                    
                    // There are two scenerios in this case one is that
                    // option alphabet is actually missing and the
                    // other scenerio is that option starts in second line
                    
                    unset($this->mcqs[$mcqs_index]['option_values']);
                    
                    $answer_added = true;
                    $mcqs_hint_inner_index = 1;
                    $mcqs_index++;
                    $key = $this->default_key;
                    $currentFormat = [];
                }else{
                    // 
                }
                // $this->mcqs
            }
        }

        if (!$handled) {
            
            $prev_index = $answer_added ? $mcqs_index - 1 : $mcqs_index;
            if (!isset($this->mcqs[$prev_index])) return;

            if ($numPr) {
                $numId = $xpath->evaluate('string(w:numId/@w:val)', $numPr);
                $ilvl = $xpath->evaluate('string(w:ilvl/@w:val)', $numPr);
                if ($ilvl === '') $ilvl = '0';
                $format = $numIdToFormat[$numId][$ilvl] ?? null;

                if ($format === 'upperRoman') {
                    $check = str_replace([' ', ':'], ['_', ''], strtolower($text_line_trim));
                    if (in_array($check, ['correct_message', 'incorrect_message', 'hint'])) {
                        $key = $check;
                        $handled = true;
                    }
                }
            }

            if (!$handled) {
                
                if (!isset($this->mcqs[$prev_index][$key])) {
                    if (empty($this->mcqs[0]['correct_one'])) {
                      
                        // Empty mcqs no and quiz is not event started with numpr
                        return;
                    }
                    if ($oldMsgKey && $oldMsgKey != $key) {
                        $this->add_remaining_tags($currentFormat, $mcqs_index, $oldMsgKey);
                    }

                    $oldMsgKey = $key;
                    $currentFormat = [];
                    $numId = $numPr ? $xpath->evaluate('string(w:numId/@w:val)', $numPr) : null;
                    $ilvl = $numPr ? $xpath->evaluate('string(w:ilvl/@w:val)', $numPr) : '0';
                    if ($ilvl === '') $ilvl = '0';
                    $format = ($numPr && $numId) ? ($numIdToFormat[$numId][$ilvl] ?? null) : null;

                    if ($format === 'bullet' || $format === 'decimal') {
                        $currentFormat[] = $format === 'bullet' ? 'ul' : 'ol';
                        $this->mcqs[$prev_index][$key] = '<' . end($currentFormat) . ' class="docx-' . end($currentFormat) . '">';
                    } else {
                        $currentFormat[] = 'p';
                        $this->mcqs[$prev_index][$key] = '<p class="mcqs-docx-import">';
                    }
                }

                if ($numPr) {
                    $numId = $xpath->evaluate('string(w:numId/@w:val)', $numPr);
                    $ilvl = $xpath->evaluate('string(w:ilvl/@w:val)', $numPr);
                    if ($ilvl === '') $ilvl = '0';
                    $format = $numIdToFormat[$numId][$ilvl] ?? null;
                    $current = end($currentFormat);
                    if ($current === 'p') {
                        array_pop($currentFormat);
                        $this->mcqs[$prev_index][$key] .= '</p>';
                    }
                    if (!in_array(end($currentFormat), ['ul', 'ol'])) {
                        $currentFormat[] = $format === 'bullet' ? 'ul' : 'ol';
                        $this->mcqs[$prev_index][$key] .= '<' . end($currentFormat) . ' class="docx-' . end($currentFormat) . '">';
                    }
                    $this->mcqs[$prev_index][$key] .= '<li class="docx-li">' . $line . '</li>';
                    $mcqs_hint_inner_index++;
                } else if (
                    // trim($line)
                    $text_line_trim
                ) {
                    $current = end($currentFormat);
                    if ($current == 'ol' || $current == 'ul') {
                        array_pop($currentFormat);
                        $this->mcqs[$prev_index][$key] .= '</' . $current . '>';
                    }
                    if ($current !== 'p') {

                        $currentFormat[] = 'p';
                        $this->mcqs[$prev_index][$key] .= '<p class="mcqs-docx-import">';
                    }
                    $this->mcqs[$prev_index][$key] .= $line;
                    if (end($currentFormat) === 'p') {
                        array_pop($currentFormat);
                        $this->mcqs[$prev_index][$key] .= '</p>';
                    }
                }
            }
        }
    }


    public function add_student_category($mcqs_index, $categories_data)
    {

        $categories_data = trim($categories_data);
        $categories_data_array = explode('|', $categories_data);
        $taxonomy  = 'multi_question_category';
        $quiz_term_ids = [];

        foreach ($categories_data_array as $path) {

            // Split hierarchy
            $categories = explode('>', $path);

            /*
        Output:

        Array
        (
            [0] => Nursing Practice 2
            [1] => Care of At-Risk Neonate, Infant, Toddler, Pre-school, School-age Sick Child, and Adolescent with Alterations in Health Status (Acute and Chronic)
        )
*/

            $previous_parent_id = 0;
            $term_id = 0;
            //    $previous_parent_cat = '';
            $len = count($categories);

            for ($i = 0; $i < $len; $i++) {
                $category_name = trim($categories[$i]);
                $small_cat_name = strtolower($category_name);

                if (!empty($this->docx_category_ids[$small_cat_name])) {
                    $previous_parent_id = $this->docx_category_ids[$small_cat_name];
                    // $quiz_category_id = $this->docx_category_ids[$small_cat_name];
                    // $quiz_term_ids[$previous_parent_id] = true;
                    $term_id = $previous_parent_id;
                } else {

                    global $wpdb;
                    // if(term_exists())
                    $sql = "SELECT t.term_id
    FROM {$wpdb->terms} t
    INNER JOIN {$wpdb->term_taxonomy} tt
        ON t.term_id = tt.term_id
    WHERE t.name = %s
      AND tt.taxonomy = %s
";

                    $args = [$category_name, $taxonomy];

                    if ($previous_parent_id) {
                        $sql .= " AND tt.parent = %d";
                        $args[] = $previous_parent_id;
                    }

                    $cat_id = $wpdb->get_var(
                        $wpdb->prepare($sql, ...$args)
                    );

                    if (empty($cat_id)) {
                        $term = wp_insert_term(
                            $category_name,
                            $taxonomy,
                            $previous_parent_id ? [
                                'parent' => (int) $previous_parent_id,
                            ] : []
                        );

                        $cat_id = $term['term_id'];
                    }

                    if ($cat_id) {
                        // $quiz_term_ids[$cat_id] = true;
                        $term_id = $cat_id;
                        $this->docx_category_ids[$small_cat_name] = $cat_id;
                        $previous_parent_id = $cat_id;
                    }
                }
            }

            if($term_id){
                $quiz_term_ids[$term_id] = true;
            }
        }

        if(!empty($quiz_term_ids)){
           
            $this->mcqs[$mcqs_index]['term_ids'] = $quiz_term_ids;
        }
    }

    public function add_remaining_tags(&$currentFormat, $mcqs_index, $key)
    {
        // --- Close all remaining tags ---
        while (!empty($currentFormat)) {
            $tag = array_pop($currentFormat);
            $this->mcqs[$mcqs_index - 1][$key] .= '</' . $tag . '>';
        }
    }


    public function handle_answer_option(&$handled, &$mcqs_index, $option_set = true){
         $handled = true;
            if (isset($this->mcqs[$mcqs_index])) {
                $set_index = 0;
                if (!isset($this->mcqs[$mcqs_index]['correct_one'])) {
                    $this->mcqs[$mcqs_index]['correct_one'] = [['option' => $text_line_trim[0]]];
                    $this->mcqs[$mcqs_index]['option_values'] = [$text_line_trim];
                } else {
                    $set_index = count($this->mcqs[$mcqs_index]['correct_one']);
                    $this->mcqs[$mcqs_index]['correct_one'][$set_index] = ['option' => $text_line_trim[0]];
                    $this->mcqs[$mcqs_index]['option_values'][] = $text_line_trim;
                }

                preg_match($this->point_matching_pattern, $text_line_trim, $matches);
                if (!empty($matches)) {
                    $this->mcqs[$mcqs_index]['correct_one'][$set_index]['points'] = $matches['num'];
                }

                $quiz_type = substr($text_line_trim, -4);
                if (isset($this->docx_mcqs_format_bind[$quiz_type])) {
                    $this->mcqs[$mcqs_index]['quiz_type'] = $quiz_type;
                    $len = count($this->mcqs[$mcqs_index]['option_values']);

                    if ($quiz_type == '[FB]' || $quiz_type == '[FC]' || $quiz_type == '[MX]') {
                        $temp_opts = [];
                        for ($f = 0; $f < $len; $f++) {
                            $temp_opts[$f] = [
                                'option' => ltrim(substr($this->mcqs[$mcqs_index]['option_values'][$f], 2)),
                                'alphabet' => $this->mcqs[$mcqs_index]['option_values'][$f][0]
                            ];
                            if (isset($this->mcqs[$mcqs_index]['correct_one'][$f]['points'])) {
                                $this->clean_fill_blank_option($temp_opts, $f, $quiz_type);
                                $temp_opts[$f]['points'] = $this->mcqs[$mcqs_index]['correct_one'][$f]['points'];
                                $temp_opts[$f]['option'] = rtrim(str_replace("[P:{$temp_opts[$f]['points']}]", '', $temp_opts[$f]['option']));
                            }
                        }
                        $this->clean_fill_blank_option($temp_opts, $len - 1, $quiz_type);
                        $this->mcqs[$mcqs_index]['correct_one'] = $temp_opts;
                        if (($full_point = $this->add_full_point($mcqs_index, $len - 1)) !== false) {
                            $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = str_replace("[FP:{$full_point}]", '', $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']);
                        }
                        if (preg_match('/\[SM\](?=$|\s*\[)/', $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = rtrim($this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']))) {
                            $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option'] = preg_replace('/\[SM\](?=$|\s*\[)/', '', $this->mcqs[$mcqs_index]['correct_one'][$len - 1]['option']);
                            $this->mcqs[$mcqs_index]['same_message'] = true;
                        }
                    } else {
                        $this->add_full_point($mcqs_index, $len - 1);
                        if (preg_match('/\[SM\](?=$|\s*\[)/', $this->mcqs[$mcqs_index]['option_values'][$len - 1])) {
                            $this->mcqs[$mcqs_index]['same_message'] = true;
                        }
                        if ($quiz_type != '[SR]') {
                            $option_len = count($this->mcqs[$mcqs_index]['option_values']);
                            for ($i = 0; $i < $option_len; $i++) {
                                if (preg_match('/\[IA\](?=$|\s*\[)/', $this->mcqs[$mcqs_index]['option_values'][$i])) {
                                    $this->mcqs[$mcqs_index]['correct_one'][$i]['incorrect_answer'] = true;
                                }
                            }
                        }
                    }
                    unset($this->mcqs[$mcqs_index]['option_values']);
                    $this->mcqs[$mcqs_index]['q'] = preg_replace('/(?:<br>)+$/', '', $this->mcqs[$mcqs_index]['q']);
                    if ($oldMsgKey) {
                        $this->add_remaining_tags($currentFormat, $mcqs_index, $oldMsgKey);
                        $oldMsgKey = null;
                    }
                    $answer_added = true;
                    $mcqs_hint_inner_index = 1;
                    $mcqs_index++;
                    $key = $this->default_key;
                    $currentFormat = [];
                }
            }
    }
    public function add_old_format(&$oldFormat, $format)
    {
        $oldFormat = $format == 'decimal'
            ? '</p>'
            : (
                ($format === 'upperRoman'
                    || $format == 'lowerRoman')
                ? '</li></ol>'
                : '</li></ul>' //for 'bullet, 'bulletText
            );
    }
    private function add_option_with_line(&$single_mcq, $trimmed)
    {
        $last_key = array_key_last($single_mcq['options']);
        if (!empty(trim($single_mcq['options'][$last_key]))) {
            $single_mcq['options'][$last_key] .= '<br>';
        }
        $single_mcq['options'][$last_key] .= $trimmed;
    }

    public function is_fill_blank($trimmed, &$single_mcq, &$mcqs_added, $text)
    {
        if (
            str_ends_with($trimmed, '[FB]')
            || str_ends_with($trimmed, '[FC]')
        ) {
            // error_log('final mcqs which needs replacement '.$single_mcq['q']);

            $single_mcq['q'] = preg_replace('/(?:<[^>]+>\s*)*\[\s*(FB|FC)\s*\](?:\s*<\/[^>]+>)*\s*$/i', '', $single_mcq['q']);
            $single_mcq['q'] = rtrim($single_mcq['q']) . '</span></p>';

            // error_log('after replacement '.$single_mcq['q']);

            $mcqs_added = true;
        }
    }

    /**
     * Quizzes in docx can have question type [FP:4] which 
     * stands for 4 points for this quiz.
     * 
     * It has two behavior if it's set on a quiz where 
     * no other answer has points defined then it's question points.
     * 
     * Otherwise, we will assign this to the options which doesn't have
     * any points defined. 
     */
    public function add_full_point($mcqs_index, $last_index)
    {

        preg_match(
            $this->full_matching_pattern,
            $this->mcqs[$mcqs_index]['option_values'][$last_index],
            $matches
        );


        if (
            !empty($matches)
        ) {
            /*
            if($last_index == 0){
                // Only one option is correct
                $this->mcqs[$mcqs_index]['question_points'] = $matches['num'];
            }else{
                */
            $has_points = false;

            for ($i = 0; $i <= $last_index; $i++) {
                if (!empty($this->mcqs[$mcqs_index]['correct_one'][$i]['points'])) {
                    $has_points = true;
                }
            }

            if ($has_points) {
                for ($i = 0; $i <= $last_index; $i++) {
                    if (!isset($this->mcqs[$mcqs_index]['correct_one'][$i]['points'])) {
                        $this->mcqs[$mcqs_index]['correct_one'][$i]['points'] = $matches['num'];
                    }
                }
            } else {
                $this->mcqs[$mcqs_index]['question_points'] = $matches['num'];
            }
            // }  
            return $matches['num'];
        }
        return false;
    }
    private function getHyperlinkUrl($rId)
    {
        if (!$rId || !$this->relationshipsXml) {
            return null;
        }

        $relXpath = new DOMXPath($this->relationshipsXml);
        $relXpath->registerNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
        $targetNode = $relXpath->query("//r:Relationship[@Id='$rId']")->item(0);

        return $targetNode ? $targetNode->getAttribute('Target') : null;
    }

    private function clean_fill_blank_option(&$temp_opts, $i, $quiz_type)
    {
        if (str_ends_with($temp_opts[$i]['option'], $quiz_type)) {
            $temp_opts[$i]['option'] = rtrim(substr(
                $temp_opts[$i]['option'],
                0,
                -4
            ));
        }
    }
}