<?php

trait OMMLtoLatexConverter{
    public DOMDocument $equation_dom;
    public function ommlInit()
    {
        $this->equation_dom = new DOMDocument();
        $this->equation_dom->preserveWhiteSpace = false;
    }


    public function convert($ommlXml)
    {

        $this->validate($ommlXml);

        $this->equation_dom->loadXML($ommlXml);
        $xpath = new DOMXPath($this->equation_dom);
        $this->registerNamespaces($xpath);

        $oMath = $xpath->query('//m:oMath')->item(0);

        if (!$oMath) {
            error_log("No <m:oMath> found in XML.");
            error_log($ommlXml);
            $oMath = $xpath->query('//m:oMathPara')->item(0);
            if(!$oMath){
                error_log('Neither <m:oMath> nor <m:oMathPara> is found in XML');
                return '';
            }
        }

        if (!$oMath->firstChild) {
            error_log("<m:oMath>/<m:oMathPara> has no children.");
            error_log($ommlXml);
            return '';
        }

        $latex = '';
        foreach ($oMath->childNodes as $child) {
            $latex .= $this->parseElement($xpath, $child);
        }        
        return $latex;

        // return $this->parseElement($xpath, $oMath->firstChild);
    }

       public function validate(&$ommlXml){
        $ommlXml = trim($ommlXml);
        $should_end_with = str_starts_with($ommlXml, '<m:oMathPara')
                            ? '</m:oMathPara>'
                            :  '</m:oMath>';

        if(!str_ends_with($ommlXml, $should_end_with)){
            $remove_extra = $should_end_with === '</m:oMath>'
                                ? 'oMathPara'
                                : 'oMath';

            $ommlXml = preg_replace('/(<\/m:'.$remove_extra.'>)+$/', '</m:'.$remove_extra.'>', $ommlXml);

            $ommlXml .= $should_end_with;
        }
        
        return $ommlXml;
    }    


    private function parseElement(DOMXPath $xpath, DOMNode $node)
    {
        // echo $node->nodeName . '<br>';
        switch ($node->nodeName) {
            case 'm:f': // Fraction
                return $this->parseFraction($xpath, $node);
            case 'm:sup': // Superscript
                return $this->parseSuperscript($xpath, $node);
            case 'm:sSup':
                return $this->parseSSup($xpath, $node);
            case 'm:sSub': // Subscript structure (base and sub)
                return $this->parseSSub($xpath, $node);
                // case 'm:sSub':
                //     return $this->parseStructuredSubscript($xpath, $node);
            case 'm:sub': // Subscript
                return $this->parseSubscript($xpath, $node);
            case 'm:r': // Math run
                return $this->parseRun($xpath, $node);
            case 'm:t': // Text
                return $node->nodeValue;
            case 'm:rad': // Square root
                return $this->parseRadical($xpath, $node);
            case 'm:d': // Delimiter (parentheses, brackets, etc.)
                return $this->parseDelimiter($xpath, $node);
            default:
                $latex = '';
                foreach ($node->childNodes as $child) {
                    $latex .= $this->parseElement($xpath, $child);
                }
                return $latex;
        }
    }
    private function parseDelimiter(DOMXPath $xpath, DOMNode $node): string
    {
        // <m:d> usually has <m:e> inside for the content
        $eNode = $xpath->query('m:e', $node)->item(0);

        $inner = $eNode ? $this->parseElement($xpath, $eNode) : '';

        // For now assume standard parentheses
        return '(' . $inner . ')';
    }

    private function parseSSup(DOMXPath $xpath, DOMNode $node)
{
    $baseNode = $xpath->query('m:e', $node)->item(0);
    $supNode = $xpath->query('m:sup', $node)->item(0);

    $base = $baseNode ? $this->parseElement($xpath, $baseNode) : '';
    $sup = $supNode ? $this->parseElement($xpath, $supNode) : '';

    return $base . '^{' . $sup . '}';
}

    private function parseStructuredSubscript(DOMXPath $xpath, DOMNode $node)
    {
        $baseNode = $xpath->query('m:e', $node)->item(0);
        $subNode = $xpath->query('m:sub', $node)->item(0);

        $base = $baseNode ? $this->parseElement($xpath, $baseNode) : '';
        $sub = $subNode ? $this->parseElement($xpath, $subNode) : '';

        return $base . '_{' . $sub . '}';
    }

    // //   private function parseElement_old(DOMXPath $xpath, DOMNode $node)
    // {
    //     switch ($node->nodeName) {
    //         case 'm:f':
    //             return $this->parseFraction($xpath, $node);
    //         case 'm:sup':
    //             return $this->parseSuperscript($xpath, $node);
    //         case 'm:sub':
    //             return $this->parseSubscript($xpath, $node);
    //         case 'm:rad':
    //             return $this->parseRadical($xpath, $node);
    //         case 'm:r':
    //             return $this->parseRun($xpath, $node);
    //         case 'm:t':
    //             return $node->nodeValue;
    //         default:
    //             $latex = '';
    //             foreach ($node->childNodes as $child) {
    //                 $latex .= $this->parseElement($xpath, $child);
    //             }
    //             return $latex;
    //     }
    // // }




    private function parseRadical(DOMXPath $xpath, DOMNode $node)
    {
        $eNode = $xpath->query('m:e', $node)->item(0); // The expression under the root

        $expression = $eNode ? $this->parseElement($xpath, $eNode) : '';

        return '\\sqrt{' . $expression . '}';
    }


    private function parseSSub(DOMXPath $xpath, DOMNode $node)
    {
        $baseNode = $xpath->query('m:e', $node)->item(0);
        $subNode = $xpath->query('m:sub', $node)->item(0);

        $base = $baseNode ? $this->parseElement($xpath, $baseNode) : '';
        $sub = $subNode ? $this->parseElement($xpath, $subNode) : '';

        return $base . '_{' . $sub . '}';
    }

    private function parseSubscript(DOMXPath $xpath, DOMNode $node)
    {
        $subContent = '';
        foreach ($node->childNodes as $child) {
            $subContent .= $this->parseElement($xpath, $child);
        }
        return '_{' . $subContent . '}';
    }
    //    private function parseRadical(DOMXPath $xpath, DOMNode $node): string
    // {
    //     $degreeNode = $xpath->query('.//m:deg', $node)->item(0);
    //     $expressionNode = $xpath->query('.//m:e', $node)->item(0);

    //     // If nth root (like cube root)
    //     if ($degreeNode) {
    //         $degreeLatex = $this->parseElement($xpath, $degreeNode);
    //         $expressionLatex = $this->parseElement($xpath, $expressionNode);
    //         return '\sqrt[' . $degreeLatex . ']{' . $expressionLatex . '}';
    //     }

    //     // Default is square root
    //     $expressionLatex = $this->parseElement($xpath, $expressionNode);
    //     return '\sqrt{' . $expressionLatex . '}';
    // }



    private function parseFraction(DOMXPath $xpath, DOMNode $node)
    {
        $numNode = $xpath->query('m:num', $node)->item(0);
        $denNode = $xpath->query('m:den', $node)->item(0);

        $numerator = $this->parseElement($xpath, $numNode);
        $denominator = $this->parseElement($xpath, $denNode);

        return '\\frac{' . $numerator . '}{' . $denominator . '}';
    }

    private function parseSuperscript_old(DOMXPath $xpath, DOMNode $node)
    {
        $baseNode = $xpath->query('m:e', $node)->item(0);
        $supNode = $xpath->query('m:sup', $node)->item(0);

        $base = $baseNode ? $this->parseElement($xpath, $baseNode) : '';
        $sup = $supNode ? $this->parseElement($xpath, $supNode) : '';

        return $base . '^{' . $sup . '}';
    }
    private function parseSuperscript(DOMXPath $xpath, DOMNode $node)
{
    $supContent = '';
    foreach ($node->childNodes as $child) {
        $supContent .= $this->parseElement($xpath, $child);
    }
    // return '^{' . $supContent . '}';
    return $supContent;
}


    // private function parseSubscript(DOMXPath $xpath, DOMNode $node)
    // {

    //     $base = $this->parseElement($xpath, $xpath->query('m:e', $node)->item(0));
    //     $sub = $this->parseElement($xpath, $xpath->query('m:sub', $node)->item(0));
    //     return $base . '_{' . $sub . '}';
    // }

    private function parseSubscript_old(DOMXPath $xpath, DOMNode $node)
    {
        $baseNode = $xpath->query('m:e', $node)->item(0);
        $subNode = $xpath->query('m:sub', $node)->item(0);

        $base = $baseNode ? $this->parseElement($xpath, $baseNode) : '';
        $sub = $subNode ? $this->parseElement($xpath, $subNode) : '';

        return $base . '_{' . $sub . '}';
    }


    private function parseRun_old(DOMXPath $xpath, DOMNode $node)
    {
        $text = '';

        foreach ($xpath->query('.//m:t', $node) as $tNode) {
            $text .= $tNode->nodeValue;
        }
        return $text;
    }
    private function parseRun(DOMXPath $xpath, DOMNode $node): string
    {
        $result = '';

        foreach ($node->childNodes as $child) {
            // echo 'Child Node Name in ParseRun: ' . $child->nodeName . '<br>';
            if ($child->nodeName === 'm:t') {
                // if ($result && $child->nodeValue && $child->nodeValue[0] != ' ' && $result[strlen($result) - 1] != ' ') {
                //     $result .= ' ';
                // }
                $result .= $child->nodeValue;
            } elseif ($child->nodeName === 'm:oMath' || $child->nodeName === 'm:rad' || $child->nodeName === 'm:f' || $child->nodeName === 'm:sup' || $child->nodeName === 'm:sub') {
                // Recursively parse embedded math
                $result .= $this->parseElement($xpath, $child);
            }
        }
        $result = str_replace([
            '×', ','], 
            ['\\times ', '{,}'], 
            $result);
        return $result;
    }


    private function registerNamespaces(DOMXPath $xpath)
    {
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/officeDocument/2006/math');
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    }
}