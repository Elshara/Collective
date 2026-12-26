<?php
namespace Collective;

/**
 * Returns the signs of formulas by their names in TeX: name => [element, sign].
 *
 *     [Markup::signs()['alpha'], Markup::signs()['leq'], Markup::signs()['sum']]  →  [['mi', 'α'], ['mo', '≤'], ['big', '∑']]
 */
return function (): array {
    static $signs = null;
    if ($signs !== null) { return $signs; }
    $signs = [];
    foreach ([
        'mi' => 'alpha α beta β gamma γ delta δ epsilon ϵ varepsilon ε zeta ζ eta η theta θ vartheta ϑ iota ι kappa κ lambda λ mu μ nu ν xi ξ omicron ο pi π varpi ϖ rho ρ varrho ϱ sigma σ varsigma ς tau τ upsilon υ phi ϕ varphi φ chi χ psi ψ omega ω Gamma Γ Delta Δ Theta Θ Lambda Λ Xi Ξ Pi Π Sigma Σ Upsilon Υ Phi Φ Psi Ψ Omega Ω '
            . 'infty ∞ partial ∂ nabla ∇ hbar ℏ ell ℓ Re ℜ Im ℑ wp ℘ aleph ℵ beth ℶ emptyset ∅ varnothing ∅ imath ı jmath ȷ angle ∠ triangle △ square □ blacksquare ■ bigstar ★ checkmark ✓ degree ° dagger † ddagger ‡ clubsuit ♣ diamondsuit ♢ heartsuit ♡ spadesuit ♠ flat ♭ natural ♮ sharp ♯ top ⊤ bot ⊥ prime ′ pounds £ euro € ldots … dots … cdots ⋯ vdots ⋮ ddots ⋱',
        'mo' => 'times × div ÷ cdot ⋅ pm ± mp ∓ ast ∗ star ⋆ circ ∘ bullet ∙ oplus ⊕ ominus ⊖ otimes ⊗ oslash ⊘ odot ⊙ cap ∩ cup ∪ sqcap ⊓ sqcup ⊔ vee ∨ lor ∨ wedge ∧ land ∧ setminus ∖ wr ≀ neg ¬ lnot ¬ forall ∀ exists ∃ nexists ∄ therefore ∴ because ∵ '
            . 'leq ≤ le ≤ geq ≥ ge ≥ neq ≠ ne ≠ equiv ≡ approx ≈ cong ≅ sim ∼ simeq ≃ propto ∝ ll ≪ gg ≫ prec ≺ succ ≻ preceq ⪯ succeq ⪰ subset ⊂ supset ⊃ subseteq ⊆ supseteq ⊇ subsetneq ⊊ supsetneq ⊋ in ∈ ni ∋ notin ∉ mid ∣ nmid ∤ parallel ∥ nparallel ∦ perp ⊥ vdash ⊢ dashv ⊣ models ⊨ asymp ≍ doteq ≐ bowtie ⋈ leqslant ⩽ geqslant ⩾ lesssim ≲ gtrsim ≳ '
            . 'to → rightarrow → gets ← leftarrow ← leftrightarrow ↔ Rightarrow ⇒ implies ⟹ Leftarrow ⇐ impliedby ⟸ Leftrightarrow ⇔ iff ⟺ uparrow ↑ downarrow ↓ updownarrow ↕ Uparrow ⇑ Downarrow ⇓ mapsto ↦ longmapsto ⟼ longrightarrow ⟶ longleftarrow ⟵ hookrightarrow ↪ hookleftarrow ↩ nearrow ↗ searrow ↘ swarrow ↙ nwarrow ↖ rightleftharpoons ⇌ leadsto ⇝ '
            . 'langle ⟨ rangle ⟩ lceil ⌈ rceil ⌉ lfloor ⌊ rfloor ⌋ lbrace { rbrace } lbrack [ rbrack ] vert | lvert | rvert | Vert ‖ lVert ‖ rVert ‖ backslash \\ colon :',
        'big' => 'sum ∑ prod ∏ coprod ∐ bigcup ⋃ bigcap ⋂ bigvee ⋁ bigwedge ⋀ bigoplus ⨁ bigotimes ⨂ bigodot ⨀ bigsqcup ⨆ biguplus ⨄',
        'int' => 'int ∫ iint ∬ iiint ∭ oint ∮ oiint ∯',
        'over' => 'hat ^ widehat ^ bar ¯ vec → dot ˙ ddot ¨ dddot ⃛ tilde ~ widetilde ~ acute ´ grave ` check ˇ breve ˘ mathring ˚ overline ‾ overrightarrow → overleftarrow ← overbrace ⏞',
        'under' => 'underline _ underbrace ⏟ underrightarrow → underleftarrow ←',
    ] as $element => $list) { foreach (array_chunk(explode(' ', $list), 2) as [$name, $sign]) { $signs[$name] = [$element, $sign]; } }
    foreach (explode(' ', 'lim liminf limsup max min sup inf det gcd Pr argmax argmin') as $name) { $signs[$name] = ['limit', ['liminf' => 'lim inf', 'limsup' => 'lim sup', 'argmax' => 'arg max', 'argmin' => 'arg min'][$name] ?? $name]; }
    foreach (explode(' ', 'sin cos tan cot sec csc arcsin arccos arctan sinh cosh tanh coth log ln lg exp deg dim ker hom arg') as $name) { $signs[$name] = ['function', $name]; }
    return $signs;
};
