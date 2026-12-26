<?php
/**
 * Breaker-board house illustration. Zones light up with the switches below (see main.js).
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }
$on = $on ?? ['emergency'];
$z = function ($k) use ($on) { return in_array($k, $on, true) ? ' on' : ''; };
?>
<svg class="house" viewBox="0 0 560 420" role="img" aria-label="A house whose rooms light up as you switch services on">
    <path d="M40 160 L280 30 L520 160" fill="none" stroke="#8592ad" stroke-width="10" stroke-linejoin="round"/>
    <rect x="70" y="160" width="420" height="220" fill="#22304a" stroke="#8592ad" stroke-width="4"/>
    <path d="M0 382H560" stroke="#8592ad" stroke-width="4"/>
    <g class="zone<?php echo $z('fire'); ?>" data-z="fire"><path class="lit" d="M130 148 L280 66 L430 148Z"/><circle class="kit" cx="280" cy="116" r="17"/><circle class="kit" cx="280" cy="116" r="6"/></g>
    <g class="zone<?php echo $z('eicr'); ?>" data-z="eicr"><rect class="lit" x="84" y="174" width="192" height="94"/><path class="kit" d="M150 190h60v62h-60zM162 222l12 12 26-28"/></g>
    <g class="zone<?php echo $z('rewire'); ?>" data-z="rewire"><rect class="lit" x="284" y="174" width="192" height="94"/><path class="kit" d="M380 174v30m-22 24l22-24 22 24zM300 252c40-34 70 20 110-6s40 6 56 0"/></g>
    <g class="zone<?php echo $z('board'); ?>" data-z="board"><rect class="lit" x="84" y="276" width="192" height="92"/><path class="kit" d="M130 296h100v54h-100zM146 308v24m18-24v24m18-24v24m18-24v24m16-24v24"/></g>
    <g class="zone<?php echo $z('emergency'); ?>" data-z="emergency"><rect class="lit" x="296" y="286" width="62" height="94"/><circle class="kit" cx="346" cy="336" r="3"/><circle class="glow" cx="327" cy="276" r="7" fill="#ff5a4e"/></g>
    <g class="zone out<?php echo $z('ev'); ?>" data-z="ev"><rect class="lit" x="376" y="286" width="100" height="92"/><path class="kit" d="M502 296h32v46h-32zM518 306l-7 15h11l-7 14M502 332c-30 0-10 34-48 30"/><path class="kit" d="M386 362v-16l14-22h50l16 22v16zM398 362v10m56-10v10"/></g>
    <path class="wire<?php echo $z('fire'); ?>" data-w="fire" d="M180 322 L80 322 L80 166 L280 166 L280 134"/>
    <path class="wire<?php echo $z('eicr'); ?>" data-w="eicr" d="M180 296 L180 252"/>
    <path class="wire<?php echo $z('rewire'); ?>" data-w="rewire" d="M230 296 L280 272 L380 272 L380 250"/>
    <path class="wire<?php echo $z('emergency'); ?>" data-w="emergency" d="M230 322 L296 322"/>
    <path class="wire<?php echo $z('ev'); ?>" data-w="ev" d="M230 344 L300 396 L500 396 L518 342"/>
    <path class="wire<?php echo $z('board'); ?>" data-w="board" d="M0 340 L130 322"/>
</svg>
