<?php
namespace Collective;

/**
 * Makes a formula in MathML, which browsers show and read aloud, of the way in which formulas are written in TeX. What has
 * been written is kept in it, so that the formula can be changed later.
 *
 *     $of = fn ($text) => preg_replace('@^<math><semantics>(.*)<annotation.*$@s', '$1', Markup::maths($text));
 *     $of('x^2+1')  →  '<mrow><msup><mi>x</mi><mn>2</mn></msup><mo>+</mo><mn>1</mn></mrow>'
 *     $of('\frac{a}{\sqrt[3]{12.5}}')  →  '<mfrac><mi>a</mi><mroot><mn>12.5</mn><mn>3</mn></mroot></mfrac>'
 *     $of('\sum_{i=1}^n x_i')  →  '<mrow><munderover><mo>∑</mo><mrow><mi>i</mi><mo>=</mo><mn>1</mn></mrow><mi>n</mi></munderover><msub><mi>x</mi><mi>i</mi></msub></mrow>'
 *     $of('\left(\alpha\right] f\'')  →  '<mrow><mrow><mo stretchy="true">(</mo><mi>α</mi><mo stretchy="true">]</mo></mrow><msup><mi>f</mi><mo>′</mo></msup></mrow>'
 *     $of('\begin{pmatrix}1&2\\\\3&4\end{pmatrix}')  →  '<mrow><mo stretchy="true">(</mo><mtable><mtr><mtd><mn>1</mn></mtd><mtd><mn>2</mn></mtd></mtr><mtr><mtd><mn>3</mn></mtd><mtd><mn>4</mn></mtd></mtr></mtable><mo stretchy="true">)</mo></mrow>'
 *     $of('\mathbb{R} \text{ if } <x>')  →  '<mrow><mi>ℝ</mi><mtext>&nbsp;if&nbsp;</mtext><mo>&lt;</mo><mi>x</mi><mo>&gt;</mo></mrow>'
 *     $of('\hat{x} \unknown \sin 2')  →  '<mrow><mover accent="true"><mi>x</mi><mo>^</mo></mover><mtext>\unknown</mtext><mi>sin</mi><mo>' . "\u{2061}" . '</mo><mn>2</mn></mrow>'
 *     Markup::clean(Markup::maths('\binom{n}{k}', true)) === Markup::maths('\binom{n}{k}', true)  →  true
 */
return function (string $text, bool $isBlock = false): string {
    $signs = Markup::signs();
    preg_match_all('/\\\\(?:[a-zA-Z]+\*?|.)|\d+(?:[.,]\d+)*|\s+|./us', trim($text), $match);
    $tokens = $match[0];
    $at = 0;
    $escape = static fn ($text) => str_replace(' ', '&nbsp;', htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $row = static fn (array $parts) => count($parts) === 1 ? $parts[0] : '<mrow>' . implode('', $parts) . '</mrow>';
    $next = static function () use (&$tokens, &$at): ?string { while (isset($tokens[$at]) && trim($tokens[$at]) === '') { $at++; } return $tokens[$at] ?? null; };
    // The characters of a group as they are written, for texts and names
    $raw = static function () use (&$tokens, &$at, $next): string {
        if ($next() !== '{') { return ltrim($tokens[$at++] ?? '', '\\'); }
        $text = '';
        for ($depth = 1, $at++; isset($tokens[$at]) && $depth > 0; $at++) { $depth += ['{' => 1, '}' => -1][$tokens[$at]] ?? 0; if ($depth > 0) { $text .= $tokens[$at]; } }
        return $text;
    };
    // Letters in another style are characters of their own
    $styled = static function (string $text, string $style): string {
        $starts = ['bf' => [0x1D400, 0x1D41A, 0x1D7CE], 'bb' => [0x1D538, 0x1D552, 0x1D7D8], 'cal' => [0x1D49C, 0x1D4B6, 0], 'scr' => [0x1D49C, 0x1D4B6, 0], 'frak' => [0x1D504, 0x1D51E, 0], 'sf' => [0x1D5A0, 0x1D5BA, 0x1D7E2], 'tt' => [0x1D670, 0x1D68A, 0x1D7F6]][$style] ?? null;
        $odd = ['bb' => ['C' => 'ℂ', 'H' => 'ℍ', 'N' => 'ℕ', 'P' => 'ℙ', 'Q' => 'ℚ', 'R' => 'ℝ', 'Z' => 'ℤ'], 'cal' => ['B' => 'ℬ', 'E' => 'ℰ', 'F' => 'ℱ', 'H' => 'ℋ', 'I' => 'ℐ', 'L' => 'ℒ', 'M' => 'ℳ', 'R' => 'ℛ', 'e' => 'ℯ', 'g' => 'ℊ', 'o' => 'ℴ'], 'frak' => ['C' => 'ℭ', 'H' => 'ℌ', 'I' => 'ℑ', 'R' => 'ℜ', 'Z' => 'ℨ']];
        $odd['scr'] = $odd['cal'];
        if (! $starts) { return $text; }
        return implode('', array_map(static fn ($one) => $odd[$style][$one] ?? (ctype_upper($one) ? mb_chr($starts[0] + ord($one) - 65) : (ctype_lower($one) ? mb_chr($starts[1] + ord($one) - 97) : (ctype_digit($one) && $starts[2] ? mb_chr($starts[2] + (int) $one) : $one))), mb_str_split($text)));
    };
    $argument = static function () use (&$tokens, &$at, &$atom, &$until, $next, $row): string {
        if ($next() === '{') { $at++; $parts = $until(['}']); $at++; return $row($parts); }
        return $next() === null ? '<mrow></mrow>' : ($atom()[0] ?? '<mrow></mrow>');
    };
    $edge = static function () use (&$tokens, &$at, $signs, $next, $escape): string { $token = $next() ?? '.'; $at++; $sign = $token[0] === '\\' ? ($signs[substr($token, 1)][1] ?? substr($token, 1)) : $token; return $token === '.' ? '' : '<mo stretchy="true">' . $escape($sign) . '</mo>'; };
    $table = static function (string $name) use (&$tokens, &$at, &$until, $next, $row, $raw): string {
        if ($name === 'array') { $raw(); }
        $rows = [[]];
        while ($next() !== null) {
            $rows[array_key_last($rows)][] = '<mtd>' . (($cell = $until(['&', '\\\\', '\end'])) ? $row($cell) : '') . '</mtd>';
            $end = $next();
            $at++;
            if ($end === '\\\\') { $rows[] = []; if ($next() === '[') { while (isset($tokens[$at]) && $tokens[$at++] !== ']') { } } } elseif ($end !== '&') { $raw(); break; }
        }
        if (end($rows) === ['<mtd></mtd>'] && count($rows) > 1) { array_pop($rows); }
        $isAligned = in_array(rtrim($name, '*'), ['aligned', 'align', 'split', 'eqnarray', 'cases'], true);
        $made = '<mtable' . ($isAligned ? ' columnalign="' . (str_starts_with($name, 'cases') ? 'left' : 'right left') . '" displaystyle="true"' : '') . '>' . implode('', array_map(static fn ($cells) => '<mtr>' . implode('', $cells) . '</mtr>', $rows)) . '</mtable>';
        $around = ['pmatrix' => ['(', ')'], 'bmatrix' => ['[', ']'], 'Bmatrix' => ['{', '}'], 'vmatrix' => ['|', '|'], 'Vmatrix' => ['‖', '‖'], 'cases' => ['{', '']][rtrim($name, '*')] ?? null;
        return $around ? "<mrow><mo stretchy=\"true\">$around[0]</mo>$made" . ($around[1] === '' ? '' : "<mo stretchy=\"true\">$around[1]</mo>") . '</mrow>' : $made;
    };
    // One sign or one command: [MathML, whether its limits stand above and below it]
    $atom = static function () use (&$tokens, &$at, &$until, &$argument, $signs, $escape, $row, $raw, $next, $edge, $table, $styled): ?array {
        $token = $next();
        if ($token === null) { return null; }
        $at++;
        if ($token === '{') { $parts = $until(['}']); $at++; return [$row($parts), false]; }
        if (preg_match('/^\d/', $token)) { return ["<mn>$token</mn>", false]; }
        if ($token[0] !== '\\') { return preg_match('/^\p{L}$/u', $token) ? ["<mi>$token</mi>", false] : ['<mo>' . $escape(['-' => '−', '*' => '∗'][$token] ?? $token) . '</mo>', false]; }
        $name = rtrim(substr($token, 1), '*');
        if (isset($signs[$name])) {
            [$element, $sign] = $signs[$name];
            switch ($element) {
                case 'mi': case 'mo': return ["<$element>" . $escape($sign) . "</$element>", false];
                case 'big': return ["<mo>$sign</mo>", true];
                case 'int': return ["<mo>$sign</mo>", false];
                case 'limit': return ['<mo movablelimits="true">' . $escape($sign) . '</mo>', true];
                case 'function': return ["<mi>$sign</mi><mo>&#8289;</mo>", false];
                case 'over': return ['<mover accent="true">' . $argument() . '<mo' . (preg_match('/^(over|wide)/', $name) ? ' stretchy="true"' : '') . '>' . $sign . '</mo></mover>', $name === 'overbrace'];
                case 'under': return ['<munder accentunder="true">' . $argument() . "<mo stretchy=\"true\">$sign</mo></munder>", $name === 'underbrace'];
            }
        }
        switch ($name) {
            case 'frac': case 'cfrac': return ['<mfrac>' . $argument() . $argument() . '</mfrac>', false];
            case 'dfrac': return ['<mstyle displaystyle="true"><mfrac>' . $argument() . $argument() . '</mfrac></mstyle>', false];
            case 'tfrac': return ['<mstyle displaystyle="false" scriptlevel="1"><mfrac>' . $argument() . $argument() . '</mfrac></mstyle>', false];
            case 'binom': case 'dbinom': case 'tbinom': return ['<mrow><mo stretchy="true">(</mo><mfrac linethickness="0">' . $argument() . $argument() . '</mfrac><mo stretchy="true">)</mo></mrow>', false];
            case 'sqrt': if ($next() === '[') { $at++; $root = $row($until([']'])); $at++; return ['<mroot>' . $argument() . "$root</mroot>", false]; } return ['<msqrt>' . $argument() . '</msqrt>', false];
            case 'text': case 'textrm': case 'textnormal': case 'mbox': case 'textit': case 'textbf': return ['<mtext>' . $escape($raw()) . '</mtext>', false];
            case 'mathrm': case 'operatorname': return ['<mi mathvariant="normal">' . $escape($raw()) . '</mi>', false];
            case 'mathbf': case 'boldsymbol': case 'bm': $inner = $raw(); return [str_starts_with($inner, '\\') ? '<mi>' . ($signs[trim($inner, '\\ ')][1] ?? $escape($inner)) . '</mi>' : '<mi>' . $escape($styled($inner, 'bf')) . '</mi>', false];
            case 'mathbb': case 'mathcal': case 'mathscr': case 'mathfrak': case 'mathsf': case 'mathtt': return ['<mi>' . $escape($styled($raw(), substr($name, 4))) . '</mi>', false];
            case 'mathit': case 'mathnormal': return [$argument(), false];
            case 'overset': case 'stackrel': $over = $argument(); return ['<mover>' . $argument() . "$over</mover>", false];
            case 'underset': $under = $argument(); return ['<munder>' . $argument() . "$under</munder>", false];
            case 'left': $open = $edge(); $inner = implode('', $until(['\right'])); $at++; return ["<mrow>$open$inner" . $edge() . '</mrow>', false];
            case 'middle': return [$edge(), false];
            case 'big': case 'bigl': case 'bigr': case 'Big': case 'Bigl': case 'Bigr': case 'bigg': case 'biggl': case 'biggr': case 'Bigg': case 'Biggl': case 'Biggr': $size = ['b' => '1.2em', 'B' => '1.8em'][$name[0]]; $size = str_contains($name, 'gg') ? ['b' => '2.4em', 'B' => '3em'][$name[0]] : $size; return [str_replace('stretchy="true"', "stretchy=\"true\" minsize=\"$size\" maxsize=\"$size\"", $edge()), false];
            case 'begin': return [$table($raw()), false];
            case 'color': case 'textcolor': $colour = preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', $given = $raw()) ? $given : 'inherit'; return ["<mstyle mathcolor=\"$colour\">" . $argument() . '</mstyle>', false];
            case 'boxed': return ['<menclose notation="box">' . $argument() . '</menclose>', false];
            case 'cancel': return ['<menclose notation="updiagonalstrike">' . $argument() . '</menclose>', false];
            case 'phantom': return ['<mphantom>' . $argument() . '</mphantom>', false];
            case 'displaystyle': return ['', false];
            case 'textstyle': case 'limits': case 'nolimits': case 'nonumber': case 'notag': return ['', false];
            case 'not': $inner = strip_tags($argument()); return ['<mo>' . (['=' => '≠', '∈' => '∉', '&lt;' => '≮', '&gt;' => '≯', '⊂' => '⊄', '≡' => '≢', '∣' => '∤'][$inner] ?? "$inner\u{338}") . '</mo>', false];
            case 'pmod': return ['<mrow><mspace width="1em"></mspace><mo>(</mo><mi>mod</mi><mspace width=".3em"></mspace>' . $argument() . '<mo>)</mo></mrow>', false];
            case 'bmod': case 'mod': return ['<mo lspace=".3em" rspace=".3em">mod</mo>', false];
            case ',': case 'thinspace': return ['<mspace width=".17em"></mspace>', false];
            case ':': case '>': case 'medspace': return ['<mspace width=".22em"></mspace>', false];
            case ';': case 'thickspace': return ['<mspace width=".28em"></mspace>', false];
            case '!': return ['<mspace width="-.17em"></mspace>', false];
            case ' ': case '~': return ['<mtext>&nbsp;</mtext>', false];
            case 'quad': return ['<mspace width="1em"></mspace>', false];
            case 'qquad': return ['<mspace width="2em"></mspace>', false];
            case '\\': return ['<mspace width="0"></mspace>', false];
            case '{': case '}': case '|': case '$': case '%': case '&': case '#': case '_': return ['<mo>' . $escape($name === '|' ? '‖' : $name) . '</mo>', false];
        }
        return ['<mtext>' . $escape($token) . '</mtext>', false];
    };
    // Everything up to one of the ends, with what stands above and below each part
    $until = static function (array $ends) use (&$tokens, &$at, &$atom, &$argument, $next): array {
        $parts = [];
        while (($token = $next()) !== null && ! in_array($token, $ends, true)) {
            if ($token === '}' || $token === '&' || $token === '\right') { if (! $ends) { $at++; continue; } break; }
            $isScript = $token === '^' || $token === '_';
            [$base, $isBig] = $isScript ? ['<mrow></mrow>', false] : $atom();
            $sub = $sup = null;
            $strokes = 0;
            while (($token = $next()) !== null) {
                if ($token === "'") { $strokes++; $at++; } elseif ($token === '_' && $sub === null) { $at++; $sub = $argument(); } elseif ($token === '^' && $sup === null) { $at++; $sup = $argument(); }
                elseif ($token === '\limits' || $token === '\nolimits') { $at++; $isBig = $token === '\limits'; } else { break; }
            }
            if ($strokes) { $prime = '<mo>' . ([1 => '′', '″', '‴'][$strokes] ?? str_repeat('′', $strokes)) . '</mo>'; $sup = $sup === null ? $prime : "<mrow>$prime$sup</mrow>"; }
            $after = '';
            if (str_ends_with($base, '<mo>&#8289;</mo>') && ($sub !== null || $sup !== null)) { $after = '<mo>&#8289;</mo>'; $base = substr($base, 0, -strlen($after)); }
            [$one, $two, $both] = $isBig ? ['munder', 'mover', 'munderover'] : ['msub', 'msup', 'msubsup'];
            $made = $sub !== null && $sup !== null ? "<$both>$base$sub$sup</$both>" : ($sub !== null ? "<$one>$base$sub</$one>" : ($sup !== null ? "<$two>$base$sup</$two>" : $base));
            if ($made . $after !== '') { $parts[] = $made . $after; }
        }
        return $parts;
    };
    $made = str_replace('&#8289;', "\u{2061}", $row($until([])));
    return '<math' . ($isBlock ? ' display="block"' : '') . "><semantics>$made<annotation encoding=\"application/x-tex\">" . htmlspecialchars(trim($text), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</annotation></semantics></math>';
};
