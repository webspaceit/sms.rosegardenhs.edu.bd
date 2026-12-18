<?php
use App\Core\IdCardOrnament;
[$ornamentHeading, $frame, $pattern] = IdCardOrnament::design($template);
?>
<svg class="card-art" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
    <defs>
        <linearGradient id="<?= $artId ?>-metal" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="<?= $foil ?>"/><stop offset=".35" stop-color="#fff"/>
            <stop offset=".65" stop-color="<?= $foil ?>"/><stop offset="1" stop-color="<?= $deep ?>"/>
        </linearGradient>
        <linearGradient id="<?= $artId ?>-shade" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="<?= $deep ?>"/><stop offset=".55" stop-color="<?= $mid ?>"/>
            <stop offset="1" stop-color="<?= $deep ?>"/>
        </linearGradient>
        <pattern id="<?= $artId ?>-pattern" width="24" height="24" patternUnits="userSpaceOnUse">
            <g stroke="<?= $foil ?>" stroke-width=".8" fill="none">
                <?php switch ($pattern): case 'diamond': ?>
                    <path d="M12 0 24 12 12 24 0 12Z M12 5 19 12 12 19 5 12Z"/>
                <?php break; case 'trellis': ?>
                    <path d="M0 0 24 24M24 0 0 24M12 0 24 12 12 24 0 12Z"/>
                <?php break; case 'mosaic': ?>
                    <path d="M0 0 14 0 24 14 12 24 0 14Z M0 14 14 0 12 24M14 0 24 14"/>
                <?php break; case 'stars': ?>
                    <path d="M12 3 14 10 21 12 14 14 12 21 10 14 3 12 10 10Z"/>
                <?php break; case 'petal': ?>
                    <path d="M12 12Q0 12 0 0Q12 0 12 12Q12 0 24 0Q24 12 12 12Q24 12 24 24Q12 24 12 12Q12 24 0 24Q0 12 12 12Z"/>
                <?php break; case 'waves': ?>
                    <path d="M0 5Q6 0 12 5T24 5M0 13Q6 8 12 13T24 13M0 21Q6 16 12 21T24 21"/>
                <?php break; case 'rays': ?>
                    <path d="M12 24 0 4M12 24 5 0M12 24 12 0M12 24 19 0M12 24 24 4"/>
                <?php break; default: ?>
                    <path d="M0 12C0 0 14 0 14 8S3 17 4 10 10 5 10 10M24 12c0 12-14 12-14 4s11-9 10-2-6 5-6 0"/>
                <?php endswitch; ?>
            </g>
        </pattern>
    </defs>
    <rect width="200" height="300" fill="<?= $pale ?>"/>
    <g fill="none" stroke="url(#<?= $artId ?>-metal)">
        <?php if ($frame === 'double'): ?>
            <rect x="4" y="4" width="192" height="292" rx="5" stroke-width="2"/>
            <rect x="8" y="8" width="184" height="284" rx="3" stroke-width="1"/>
        <?php elseif ($frame === 'corners'): ?>
            <rect x="5" y="5" width="190" height="290" rx="4"/>
            <path d="M5 28V5h23M172 5h23v23M5 272v23h23M172 295h23v-23" stroke-width="3"/>
        <?php elseif ($frame === 'steps'): ?>
            <path d="M4 18h5V9h10V4h162v5h10v9h5v264h-5v9h-10v5H19v-5H9v-9H4Z" stroke-width="2"/>
        <?php elseif ($frame === 'facets'): ?>
            <path d="M5 25 15 5h170l10 20v250l-10 20H15L5 275Z" stroke-width="2"/>
        <?php elseif ($frame === 'rosette'): ?>
            <rect x="5" y="5" width="190" height="290" rx="12" stroke-width="2" stroke-dasharray="3 2"/>
        <?php else: ?>
            <rect x="5" y="5" width="190" height="290" rx="5" stroke-width="1.5"/>
        <?php endif; ?>
    </g>
    <?php if (in_array($frame, ['leaves', 'waves', 'rays', 'facets', 'rosette'], true)): ?>
        <g fill="url(#<?= $artId ?>-pattern)" opacity=".38">
            <path d="M5 110h10v150H5ZM185 110h10v150h-10Z"/>
        </g>
    <?php endif; ?>
    <path d="M0 284H200V300H0Z" fill="url(#<?= $artId ?>-shade)"/>
    <path d="M0 284H200" stroke="url(#<?= $artId ?>-metal)" stroke-width="1.5"/>
</svg>
