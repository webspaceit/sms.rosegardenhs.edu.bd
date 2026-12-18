<?php
use App\Core\IdCardDesign;

$headerMid = IdCardDesign::mix($deep, $primary, .08);
$foilLight = IdCardDesign::mix($foil, '#ffffff', .52);
$foilDark = IdCardDesign::mix($foil, $deep, .25);
?>
<svg class="card-art" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
    <defs>
        <linearGradient id="<?= $artId ?>-paper" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="<?= $pale ?>"/><stop offset=".5" stop-color="<?= IdCardDesign::mix($pale, '#ffffff', .15) ?>"/><stop offset="1" stop-color="<?= $pale ?>"/>
        </linearGradient>
        <linearGradient id="<?= $artId ?>-header" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="<?= $deep ?>"/><stop offset=".55" stop-color="<?= $headerMid ?>"/><stop offset="1" stop-color="<?= $deep ?>"/>
        </linearGradient>
        <linearGradient id="<?= $artId ?>-foil" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="<?= $foilDark ?>"/><stop offset=".35" stop-color="<?= $foilLight ?>"/>
            <stop offset=".62" stop-color="<?= $foil ?>"/><stop offset="1" stop-color="<?= $foilDark ?>"/>
        </linearGradient>
        <g id="<?= $artId ?>-leaf">
            <path d="M0 0C-12-5-14-17-12-23 0-18 5-9 0 0ZM0 0C11-3 17-12 17-20 6-18 0-9 0 0Z" fill="<?= $foil ?>" fill-opacity=".5"/>
            <path d="M-11-21 0 0 15-18" fill="none" stroke="<?= $foilDark ?>" stroke-width=".7"/>
        </g>
    </defs>
    <rect width="200" height="300" fill="url(#<?= $artId ?>-paper)"/>
    <?php if ($layout === 5): ?>
        <g fill="none" stroke="<?= $foil ?>" stroke-opacity=".65" stroke-width="1">
            <rect x="5" y="5" width="190" height="290" rx="4"/>
            <rect x="9" y="9" width="182" height="282" rx="2"/>
            <?php for ($i = 0; $i < 5; $i++): ?>
                <path d="M<?= 4 + $i * 4 ?> 135V<?= 265 + $i * 4 ?>H<?= 40 + $i * 5 ?>"/>
                <path d="M<?= 196 - $i * 4 ?> 135V<?= 265 + $i * 4 ?>H<?= 160 - $i * 5 ?>"/>
            <?php endfor; ?>
        </g>
        <path d="M0 282h200v18H0Z" fill="url(#<?= $artId ?>-header)"/>
    <?php elseif ($layout === 6): ?>
        <g fill="none" stroke="<?= $foil ?>" stroke-width="1.3">
            <path d="M5 285Q24 250 17 196M195 285Q176 250 183 196"/>
            <path d="M10 291Q35 270 51 280M190 291Q165 270 149 280"/>
        </g>
        <?php for ($i = 0; $i < 4; $i++): ?>
            <use href="#<?= $artId ?>-leaf" transform="translate(<?= 17 + ($i % 2) * 2 ?> <?= 218 + $i * 17 ?>) rotate(<?= -28 + $i * 6 ?>) scale(.65)"/>
            <use href="#<?= $artId ?>-leaf" transform="translate(<?= 183 - ($i % 2) * 2 ?> <?= 218 + $i * 17 ?>) rotate(<?= 28 - $i * 6 ?>) scale(-.65 .65)"/>
        <?php endfor; ?>
        <path d="M0 285Q100 278 200 285V300H0Z" fill="url(#<?= $artId ?>-header)"/>
    <?php elseif ($layout === 7): ?>
        <path d="M0 102 18 91 5 253 0 260Z" fill="<?= $primary ?>" fill-opacity=".18"/>
        <path d="m200 106-24 21 12 131 12-9Z" fill="<?= $primary ?>" fill-opacity=".15"/>
        <g fill="none" stroke="<?= $foil ?>" stroke-opacity=".65">
            <?php for ($i = 0; $i < 5; $i++): ?>
                <path d="M<?= 3 + $i * 3 ?> 120l-3 55m<?= 190 - $i * 6 ?> 55 3-55"/>
            <?php endfor; ?>
        </g>
        <path d="M0 286 62 279 140 287 200 280V300H0Z" fill="url(#<?= $artId ?>-header)"/>
    <?php else: ?>
        <rect x="5" y="5" width="190" height="290" rx="8" fill="none" stroke="url(#<?= $artId ?>-foil)" stroke-width="3"/>
        <rect x="11" y="11" width="178" height="278" rx="5" fill="none" stroke="<?= $foil ?>" stroke-width="1"/>
        <g fill="none" stroke="<?= $foil ?>" stroke-width="1.5">
            <path d="M14 145q16-10 14-24-9 4-14 15m172 9q-16-10-14-24 9 4 14 15"/>
            <path d="M15 277q7-14 20-13-3 11-20 13m170 0q-7-14-20-13 3 11 20 13"/>
        </g>
        <path d="M0 285h200v15H0Z" fill="url(#<?= $artId ?>-header)"/>
    <?php endif; ?>
</svg>
