<?php
trait MathMLtoLatexConverter
{
    public DOMDocument $mathml_dom;

    public function mathmlInit()
    {
        $this->mathml_dom = new DOMDocument();
        $this->mathml_dom->preserveWhiteSpace = false;
    }

    public function convertMathML($mathmlXml)
    {
        $this->validateMathML($mathmlXml);

        $this->mathml_dom->loadXML($mathmlXml);
        $xpath = new DOMXPath($this->mathml_dom);

        $mathNode = $xpath->query('//*[local-name()="math"]')->item(0);
        if (!$mathNode) {
            error_log("No <math> node found in MathML.");
            return '';
        }

        $latex = '';
        foreach ($mathNode->childNodes as $child) {
            $latex .= $this->parseMathElement($xpath, $child);
        }

        return trim(preg_replace('/\s+/', ' ', $latex));
    }

    private function validateMathML(&$xml)
    {
        $xml = trim($xml);
        if (!str_starts_with($xml, '<math')) {
            $xml = '<math>' . $xml;
        }
        if (!str_ends_with($xml, '</math>')) {
            $xml .= '</math>';
        }
        return $xml;
    }

    private function parseMathElement(DOMXPath $xpath, DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return $this->escapeLatex($node->nodeValue);
        }

        switch ($node->nodeName) {
            case 'mrow': // Math row (group)
                $latex = '';
                foreach ($node->childNodes as $child) {
                    $latex .= $this->parseMathElement($xpath, $child);
                }
                return $latex;

            case 'mfrac': return $this->parseFraction($xpath, $node);
            case 'msup':  return $this->parseSuperscript($xpath, $node);
            case 'msub':  return $this->parseSubscript($xpath, $node);
            case 'msubsup': return $this->parseSubsup($xpath, $node);
            case 'msqrt': return $this->parseSqrt($xpath, $node);
            case 'mroot': return $this->parseRoot($xpath, $node);
            case 'mfenced': return $this->parseFenced($xpath, $node);
            case 'mi': 
            case 'mn': return $this->escapeLatex($node->nodeValue);
            case 'mo': return $this->mapOperator($node->nodeValue);
            default:
                $latex = '';
                foreach ($node->childNodes as $child) {
                    $latex .= $this->parseMathElement($xpath, $child);
                }
                return $latex;
        }
    }

    private function parseFraction(DOMXPath $xpath, DOMNode $node): string
    {
        $num = $this->parseMathElement($xpath, $node->childNodes->item(0));
        $den = $this->parseMathElement($xpath, $node->childNodes->item(1));
        return "\\frac{{$num}}{{$den}}";
    }

    private function parseSuperscript(DOMXPath $xpath, DOMNode $node): string
    {
        $base = $this->parseMathElement($xpath, $node->childNodes->item(0));
        $sup = $this->parseMathElement($xpath, $node->childNodes->item(1));
        return "{$base}^{ {$sup} }";
    }

    private function parseSubscript(DOMXPath $xpath, DOMNode $node): string
    {
        $base = $this->parseMathElement($xpath, $node->childNodes->item(0));
        $sub = $this->parseMathElement($xpath, $node->childNodes->item(1));
        return "{$base}_{ {$sub} }";
    }

    private function parseSubsup(DOMXPath $xpath, DOMNode $node): string
    {
        $base = $this->parseMathElement($xpath, $node->childNodes->item(0));
        $sub = $this->parseMathElement($xpath, $node->childNodes->item(1));
        $sup = $this->parseMathElement($xpath, $node->childNodes->item(2));
        return "{$base}_{ {$sub} }^{ {$sup} }";
    }

    private function parseSqrt(DOMXPath $xpath, DOMNode $node): string
    {
        $inner = $this->parseMathElement($xpath, $node->childNodes->item(0));
        return "\\sqrt{{$inner}}";
    }

    private function parseRoot(DOMXPath $xpath, DOMNode $node): string
    {
        $inner = $this->parseMathElement($xpath, $node->childNodes->item(0));
        $degree = $this->parseMathElement($xpath, $node->childNodes->item(1));
        return "\\sqrt[{$degree}]{{$inner}}";
    }

    private function parseFenced(DOMXPath $xpath, DOMNode $node): string
    {
        $open = $node->getAttribute('open') ?: '(';
        $close = $node->getAttribute('close') ?: ')';
        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= $this->parseMathElement($xpath, $child);
        }
        return "{$open}{$inner}{$close}";
    }

    private function escapeLatex(string $text): string
    {
        $text = trim($text);
        $map = [
            '×' => '\\times ', '⁢' => '', '÷' => '\\div ',
            '±' => '\\pm ', '−' => '-', '≤' => '\\leq ', '≥' => '\\geq ',
            '&' => '\\&', '_' => '\\_', '^' => '\\^{}'
        ];
        return strtr($text, $map);
    }

    private function mapOperator(string $op): string
    {
        $map = [
            '=' => '=',
            '+' => '+',
            '−' => '-',
            '-' => '-',
            '⁢' => '', // invisible times
            '×' => '\\times ',
            '÷' => '\\div ',
        ];
        return $map[trim($op)] ?? $this->escapeLatex($op);
    }
}
