<?php

class HTMLInjection {

    /**
     * @param string $selector
     * @return string|false
     */
    public static function cssToXPath(string $selector): string|false
    {
        $selector = trim($selector);
        if ($selector === '') return false;

        $xpathLowerCase = static function (?string $s = null): string {
            $expr = $s ?? 'normalize-space()';
            return "translate($expr, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz')";
        };

        $xpathEndsWith = static function (string $s1, string $s2): string {
            return 'substring(' . $s1 . ',string-length(' . $s1 . ')-string-length(' . $s2 . ')+1)=' . $s2;
        };

        $xpathLiteral = static function (string $value): string {
            if ($value === '') return "''";
            if (str_contains($value, "'") === false) return "'" . $value . "'";
            if (str_contains($value, '"') === false) return '"' . $value . '"';

            $parts = explode("'", $value);
            $out = [];

            foreach ($parts as $i => $part) {
                if ($part !== '') $out[] = "'" . $part . "'";
                if ($i !== array_key_last($parts)) $out[] = '"\'"';
            }

            return 'concat(' . implode(', ', $out) . ')';
        };

        $isNumeric = static fn(string $s): bool => preg_match('/^-?\d+$/', $s) === 1;

        $nthPredicate = static function (string $arg, string $countExpr): string|false {
            $arg = strtolower(trim($arg));
            $arg = preg_replace('/\s+/', '', $arg);

            if ($arg === '') return false;
            if ($arg === 'odd') return '[(' . $countExpr . ') mod 2 = 1]';
            if ($arg === 'even') return '[(' . $countExpr . ') mod 2 = 0]';
            if (preg_match('/^[+-]?\d+$/', $arg)) return '[(' . $countExpr . ') = ' . (int) $arg . ']';

            if (preg_match('/^([+-]?\d*)n(?:([+-]?\d+))?$/i', $arg, $m)) {
                $a = $m[1] ?? '1';
                $b = $m[2] ?? '0';

                if ($a === '' || $a === '+') $a = 1;
                elseif ($a === '-') $a = -1;
                else $a = (int) $a;

                $a = max(1, abs((int) $a));
                $b = (int) $b;

                return '[(' . $countExpr . ') >= ' . $b . ' and (((' . $countExpr . ') - ' . $b . ') mod ' . $a . ' = 0)]';
            }
            return false;
        };

        $extractBalanced = static function (string $s, int $start, string $open, string $close): array|false {
            $len = strlen($s);
            if ($start < 0 || $start >= $len || $s[$start] !== $open) return false;

            $depth = 0;
            $quote = null;
            $buf = '';

            for ($i = $start + 1; $i < $len; $i++) {
                $ch = $s[$i];

                if ($quote !== null) {
                    $buf .= $ch;
                    if ($ch === $quote && ($i === 0 || $s[$i - 1] !== '\\')) $quote = null;
                    continue;
                }

                if ($ch === '"' || $ch === "'") {
                    $quote = $ch;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === $open) {
                    $depth++;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === $close) {
                    if ($depth === 0) return [$buf, $i + 1];
                    $depth--;
                    $buf .= $ch;
                    continue;
                }

                $buf .= $ch;
            }

            return false;
        };

        $splitTopLevel = static function (string $s, string $delimiter): array {
            $parts = [];
            $buf = '';
            $round = 0;
            $square = 0;
            $quote = null;
            $len = strlen($s);

            for ($i = 0; $i < $len; $i++) {
                $ch = $s[$i];

                if ($quote !== null) {
                    $buf .= $ch;
                    if ($ch === $quote && ($i === 0 || $s[$i - 1] !== '\\')) $quote = null;
                    continue;
                }

                if ($ch === '"' || $ch === "'") {
                    $quote = $ch;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === '(') {
                    $round++;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === ')') {
                    $round = max(0, $round - 1);
                    $buf .= $ch;
                    continue;
                }

                if ($ch === '[') {
                    $square++;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === ']') {
                    $square = max(0, $square - 1);
                    $buf .= $ch;
                    continue;
                }

                if ($ch === $delimiter && $round === 0 && $square === 0) {
                    $part = trim($buf);
                    if ($part !== '') $parts[] = $part;
                    $buf = '';
                    continue;
                }

                $buf .= $ch;
            }

            $part = trim($buf);
            if ($part !== '') $parts[] = $part;
            return $parts;
        };

        $tokenize = static function (string $s): array|false {
            $tokens = [];
            $buf = '';
            $pendingOp = null;
            $len = strlen($s);
            $round = 0;
            $square = 0;
            $quote = null;

            $flush = static function () use (&$tokens, &$buf, &$pendingOp): void {
                $part = trim($buf);
                if ($part !== '') {
                    $tokens[] = [
                        'op' => $pendingOp,
                        'sel' => $part,
                    ];
                    $pendingOp = null;
                }
                $buf = '';
            };

            for ($i = 0; $i < $len; $i++) {
                $ch = $s[$i];

                if ($quote !== null) {
                    $buf .= $ch;
                    if ($ch === $quote && ($i === 0 || $s[$i - 1] !== '\\')) $quote = null;
                    continue;
                }

                if ($ch === '"' || $ch === "'") {
                    $quote = $ch;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === '(') {
                    $round++;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === ')') {
                    $round = max(0, $round - 1);
                    $buf .= $ch;
                    continue;
                }

                if ($ch === '[') {
                    $square++;
                    $buf .= $ch;
                    continue;
                }

                if ($ch === ']') {
                    $square = max(0, $square - 1);
                    $buf .= $ch;
                    continue;
                }

                if ($round === 0 && $square === 0) {
                    if (ctype_space($ch)) {
                        if (trim($buf) !== '') {
                            $flush();
                            $pendingOp = ' ';
                        }
                        continue;
                    }

                    if (str_contains('>+~^!', $ch)) {
                        $flush();

                        if ($ch === '!') {
                            $j = $i + 1;
                            while ($j < $len && ctype_space($s[$j]))
                                $j++;

                            if ($j < $len && str_contains('>+~^', $s[$j])) {
                                $pendingOp = '!' . $s[$j];
                                $i = $j;
                                continue;
                            }

                            if ($j <= $len) {
                                $pendingOp = '! ';
                                $i = $j - 1;
                                continue;
                            }

                            return false;
                        }

                        $pendingOp = $ch;
                        continue;
                    }
                }

                $buf .= $ch;
            }

            if (trim($buf) !== '')
                $flush();
            return $tokens;
        };

        $convertSimple = null;

        $convertSimple = static function (string $simple) use (
            &$convertSimple,
            $extractBalanced,
            $xpathLiteral,
            $xpathEndsWith,
            $xpathLowerCase,
            $isNumeric,
            $nthPredicate
        ): string|false {
            $simple = trim($simple);
            if ($simple === '')
                return false;

            $tag = null;
            $predicates = [];

            if ($simple[0] === '*') {
                $tag = '*';
                $simple = substr($simple, 1);
            } elseif (preg_match('/^([a-zA-Z_][a-zA-Z0-9_-]*)/', $simple, $m)) {
                $tag = $m[1];
                $simple = substr($simple, strlen($m[1]));
            } else $tag = '*';

            while ($simple !== '') {
                $ch = $simple[0];

                if ($ch === '#') {
                    if (!preg_match('/^#([^\#\.\[\]:\s\+>~!,\/]+)/', $simple, $m))
                        return false;
                    $predicates[] = '[@id=' . $xpathLiteral($m[1]) . ']';
                    $simple = substr($simple, strlen($m[0]));
                    continue;
                }

                if ($ch === '.') {
                    if (!preg_match('/^\.([^\#\.\[\]:\s\+>~!,\/]+)/', $simple, $m))
                        return false;
                    $predicates[] = '[contains(concat(" ", normalize-space(@class), " "), concat(" ", ' . $xpathLiteral($m[1]) . ', " "))]';
                    $simple = substr($simple, strlen($m[0]));
                    continue;
                }

                if ($ch === '[') {
                    $balanced = $extractBalanced($simple, 0, '[', ']');
                    if ($balanced === false)
                        return false;

                    [$inside, $next] = $balanced;
                    $inside = trim($inside);

                    if ($inside === '') return false;
                    if (!preg_match('/^([^\s~|^$*!<>=\]]+)\s*(?:(!?=|\^=|\$=|\*=|~=|\|=)\s*(.+))?$/', $inside, $m)) return false;

                    $attr = trim($m[1]);
                    $op = $m[2] ?? '';
                    $val = isset($m[3]) ? trim($m[3]) : '';

                    if ($val !== '') {
                        $first = $val[0];
                        $last = $val[strlen($val) - 1];
                        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'"))
                            $val = substr($val, 1, -1);
                    }

                    $valLit = $xpathLiteral($val);

                    if ($op === '' && $val === '') {
                        $predicates[] = '[@' . $attr . ']';
                    } elseif ($op === '=' || $op === '') {
                        $predicates[] = '[@' . $attr . '=' . $valLit . ']';
                    } elseif ($op === '!=' || $op === '!') {
                        $predicates[] = '[not(@' . $attr . ') or @' . $attr . '!=' . $valLit . ']';
                    } elseif ($op === '^=') {
                        $predicates[] = '[starts-with(@' . $attr . ',' . $valLit . ')]';
                    } elseif ($op === '$=') {
                        $predicates[] = '[' . $xpathEndsWith('@' . $attr, $valLit) . ']';
                    } elseif ($op === '*=') {
                        $predicates[] = '[contains(@' . $attr . ',' . $valLit . ')]';
                    } elseif ($op === '~=') {
                        $predicates[] = '[contains(concat(" ", normalize-space(@' . $attr . '), " "), concat(" ", ' . $valLit . ', " "))]';
                    } elseif ($op === '|=') {
                        $predicates[] = '[@' . $attr . '=' . $valLit . ' or starts-with(@' . $attr . ', concat(' . $valLit . ', "-"))]';
                    } else {
                        return false;
                    }

                    $simple = substr($simple, $next);
                    continue;
                }

                if ($ch === ':') {
                    if (!preg_match('/^:([a-zA-Z-]+)/', $simple, $m))
                        return false;

                    $name = strtolower($m[1]);
                    $simple = substr($simple, strlen($m[0]));
                    $arg = null;

                    if ($simple !== '' && $simple[0] === '(') {
                        $balanced = $extractBalanced($simple, 0, '(', ')');
                        if ($balanced === false)
                            return false;
                        [$arg, $next] = $balanced;
                        $simple = substr($simple, $next);
                        $arg = trim($arg);
                    }

                    if ($name === 'odd' || $name === 'even') {
                        $arg = $name;
                        $name = 'nth-of-type';
                    }

                    switch ($name) {
                        case 'checked':
                            $predicates[] = '[@selected or @checked]';
                            break;

                        case 'contains':
                            if ($arg === null) return false;
                            $predicates[] = '[contains(normalize-space(), ' . $xpathLiteral(trim($arg, "\"'")) . ')]';
                            break;

                        case 'icontains':
                            if ($arg === null) return false;
                            $predicates[] = '[contains(' . $xpathLowerCase . ', ' . $xpathLowerCase . '(' . $xpathLiteral(trim($arg, "\"'")) . '))]';
                            break;

                        case 'empty':
                            $predicates[] = '[not(*) and not(normalize-space())]';
                            break;

                        case 'enabled':
                        case 'disabled':
                            $predicates[] = '[@' . $name . ']';
                            break;

                        case 'first-child':
                            $predicates[] = '[not(preceding-sibling::*)]';
                            break;

                        case 'last-child':
                            $predicates[] = '[not(following-sibling::*)]';
                            break;

                        case 'only-child':
                            $predicates[] = '[not(preceding-sibling::*) and not(following-sibling::*)]';
                            break;

                        case 'first-of-type':
                            $predicates[] = '[not(preceding-sibling::*[name() = name(self::node())])]';
                            break;

                        case 'last-of-type':
                            $predicates[] = '[not(following-sibling::*[name() = name(self::node())])]';
                            break;

                        case 'only-of-type':
                            $predicates[] = '[not(preceding-sibling::*[name() = name(self::node())]) and not(following-sibling::*[name() = name(self::node())])]';
                            break;

                        case 'nth-child':
                            if ($arg === null) return false;
                            $p = $nthPredicate($arg, 'count(preceding-sibling::*) + 1');
                            if ($p === false) return false;
                            $predicates[] = $p;
                            break;

                        case 'nth-of-type':
                            if ($arg === null) return false;
                            $p = $nthPredicate($arg, 'count(preceding-sibling::*[name() = name(self::node())]) + 1');
                            if ($p === false) return false;
                            $predicates[] = $p;
                            break;

                        case 'eq':
                        case 'nth':
                            if ($arg === null || !preg_match('/^-?\d+$/', $arg)) return false;
                            $predicates[] = '[' . ((int) $arg + 1) . ']';
                            break;

                        case 'gt':
                            if ($arg === null || !preg_match('/^-?\d+$/', $arg)) return false;
                            $predicates[] = '[position() > ' . ((int) $arg + 1) . ']';
                            break;

                        case 'lt':
                            if ($arg === null || !preg_match('/^-?\d+$/', $arg)) return false;
                            $predicates[] = '[position() < ' . ((int) $arg + 1) . ']';
                            break;

                        case 'first':
                        case 'limit':
                            if ($arg !== null && $arg !== '') {
                                if (!preg_match('/^-?\d+$/', $arg)) return false;
                                $predicates[] = '[position() <= ' . (int) $arg . ']';
                            } else {
                                $predicates[] = '[1]';
                            }
                            break;

                        case 'last':
                            if ($arg !== null && $arg !== '') {
                                if (!preg_match('/^-?\d+$/', $arg)) return false;
                                $predicates[] = '[position() > last() - ' . (int) $arg . ']';
                            } else $predicates[] = '[last()]';
                            break;

                        case 'skip':
                        case 'skip-first':
                            if ($arg === null || !preg_match('/^-?\d+$/', $arg)) return false;
                            $predicates[] = '[position() > ' . (int) $arg . ']';
                            break;

                        case 'skip-last':
                            if ($arg !== null && $arg !== '') {
                                if (!preg_match('/^-?\d+$/', $arg)) return false;
                                $predicates[] = '[last() - position() >= ' . (int) $arg . ']';
                            } else $predicates[] = '[position() < last()]';
                            break;

                        case 'text':
                            $predicates[] = '[@type="text"]';
                            break;

                        case 'starts-with':
                            if ($arg === null) return false;
                            $predicates[] = '[starts-with(normalize-space(), ' . $xpathLiteral(trim($arg, "\"'")) . ')]';
                            break;

                        case 'istarts-with':
                            if ($arg === null) return false;
                            $predicates[] = '[starts-with(' . $xpathLowerCase . ', ' . $xpathLowerCase . '(' . $xpathLiteral(trim($arg, "\"'")) . '))]';
                            break;

                        case 'ends-with':
                            if ($arg === null) return false;
                            $predicates[] = '[' . $xpathEndsWith('normalize-space()', $xpathLiteral(trim($arg, "\"'"))) . ']';
                            break;

                        case 'iends-with':
                            if ($arg === null) return false;
                            $predicates[] = '[' . $xpathEndsWith($xpathLowerCase, $xpathLowerCase . '(' . $xpathLiteral(trim($arg, "\"'")) . ')') . ']';
                            break;

                        case 'selected':
                            $predicates[] = '[local-name()="option" and @selected]';
                            break;

                        case 'input':
                            $predicates[] = '[local-name()="input" or local-name()="button" or local-name()="select" or local-name()="textarea"]';
                            break;

                        case 'has':
                            if ($arg === null) return false;
                            $inner = $convertSimple($arg);
                            if ($inner === false) return false;
                            $predicates[] = '[count(.//' . ltrim($inner, '/') . ') > 0]';
                            break;

                        case 'has-parent':
                            if ($arg === null) return false;
                            $inner = $convertSimple($arg);
                            if ($inner === false) return false;
                            $predicates[] = '[count(parent::' . ltrim($inner, '/') . ') > 0]';
                            break;

                        case 'has-ancestor':
                            if ($arg === null) return false;
                            $inner = $convertSimple($arg);
                            if ($inner === false) return false;
                            $predicates[] = '[count(ancestor::' . ltrim($inner, '/') . ') > 0]';
                            break;

                        case 'has-sibling':
                            if ($arg === null) return false;
                            $inner = $convertSimple($arg);
                            if ($inner === false) return false;
                            $predicates[] = '[count(preceding-sibling::' . ltrim($inner, '/') . ') > 0 or count(following-sibling::' . ltrim($inner, '/') . ') > 0]';
                            break;

                        case 'not':
                            if ($arg === null) return false;
                            $inner = $convertSimple($arg);
                            if ($inner === false) return false;

                            $inner = trim($inner);
                            if ($inner === '') return false;

                            if ($inner[0] === '[') {
                                $inner = 'self::node()' . $inner;
                            } elseif (!preg_match('/^(self::|child::|parent::|ancestor::|ancestor-or-self::|descendant::|descendant-or-self::|following::|following-sibling::|preceding::|preceding-sibling::|@)/', $inner)) {
                                $inner = 'self::' . $inner;
                            }

                            $predicates[] = '[not(' . $inner . ')]';
                            break;

                        case 'root':
                            $predicates[] = '[not(parent::*)]';
                            break;

                        case 'target':
                            $predicates[] = '[starts-with(@href, "#")]';
                            break;

                        case 'lang':
                            if ($arg === null) return false;
                            $predicates[] = '[@lang=' . $xpathLiteral(trim($arg, "\"'")) . ']';
                            break;

                        case 'read-only':
                        case 'read-write':
                        case 'valid':
                        case 'required':
                        case 'in-range':
                        case 'out-of-range':
                            $predicates[] = '[@' . str_replace('-', '', $name) . ']';
                            break;

                        case 'http':
                        case 'https':
                        case 'mailto':
                        case 'javascript':
                            $predicates[] = '[starts-with(@href, concat(' . $xpathLiteral($name) . ', ":"))]';
                            break;

                        default:
                            return false;
                    }

                    continue;
                }

                if (ctype_space($ch)) {
                    $simple = ltrim($simple);
                    continue;
                }

                return false;
            }

            $xpath = $tag ?: '*';
            foreach ($predicates as $predicate)
                $xpath .= $predicate;

            return $xpath;
        };

        $convertGroup = static function (string $group, bool $nested = false) use (&$convertGroup, $tokenize, $convertSimple): string|false {
            $group = trim($group);
            if ($group === '')
                return false;

            $tokens = $tokenize($group);
            if ($tokens === false || $tokens === [])
                return false;

            $out = '';
            foreach ($tokens as $idx => $token) {
                $seg = $convertSimple($token['sel']);
                if ($seg === false)
                    return false;

                if ($idx === 0) {
                    if ($nested) $out .= $seg;
                    else $out .= '//' . $seg;
                    continue;
                }

                $op = $token['op'] ?? ' ';
                switch ($op) {
                    case ' ':
                        $out .= '//' . $seg;
                        break;
                    case '>':
                        $out .= '/' . $seg;
                        break;
                    case '+':
                        $out .= '/following-sibling::*[1]/self::' . $seg;
                        break;
                    case '~':
                        $out .= '/following-sibling::' . $seg;
                        break;
                    case '^':
                        $out .= '/child::*[1]/self::' . $seg;
                        break;
                    case '!^':
                        $out .= '/child::*[last()]/self::' . $seg;
                        break;
                    case '! ':
                        $out .= '/ancestor-or-self::' . $seg;
                        break;
                    case '!>':
                        $out .= '/parent::' . $seg;
                        break;
                    case '!+':
                        $out .= '/preceding-sibling::*[1]/self::' . $seg;
                        break;
                    case '!~':
                        $out .= '/preceding-sibling::' . $seg;
                        break;
                    default:
                        return false;
                }
            }

            return $out;
        };

        $groups = $splitTopLevel($selector, ',');
        if ($groups === []) return false;

        $paths = [];
        foreach ($groups as $group) {
            $path = $convertGroup($group, false);
            if ($path === false) return false;
            $paths[] = $path;
        }
        return implode(' | ', $paths);
    }

    /**
     * @param string $html
     * @param string $xpathQuery
     * @return DOMElement|null
     */
    public static function getDomElementFromXPath(string $html, string $xpathQuery): ?DOMElement
    {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);

        $dom->loadHTML($html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);
        $result = $xpath->query($xpathQuery);

        if ($result->length === 0)
            return null;
        $node = $result->item(0);
        return $node instanceof DOMElement ? $node : null;
    }

    /**
     * @param string $html
     * @param string $cssSelector
     * @return string|false
     * @throws Exception
     */
    public static function injectHtmlFromString(string $html, string $cssSelector): string|false
    {
        $domElement = self::getDomElementFromXPath($html, self::cssToXPath($cssSelector));

        // TODO: Finish this algorithm
        throw new Exception('Not implemented');
    }


}
