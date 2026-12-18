<?php
/** @var int $layout @var int $variant */
$curveEdges = [
    'M0 0H200V72Q100 153 0 72Z',
    'M0 0H200V78Q100 139 0 78Z',
    'M0 0H200V70C140 105 75 125 0 76Z',
    'M0 0H200V70Q100 153 0 70Z',
];
$curveFaces = [
    'M0 0H200V69Q100 148 0 69Z',
    'M0 0H200V74Q100 133 0 74Z',
    'M0 0H200V66C140 99 75 119 0 71Z',
    'M0 0H200V66Q100 143 0 66Z',
];
$angles = [
    'M0 0H200V73L100 109 0 73Z',
    'M0 0H200V66L100 104 0 66Z',
    'M0 0H200V58L0 100Z',
    'M0 0H200V77L145 105 55 88 0 103Z',
];
?>
<svg class="card-art" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
    <?php if ($layout === 0): ?>
        <path d="<?= $curveEdges[$variant] ?>" fill="<?= $accent ?>"/>
        <path d="<?= $curveFaces[$variant] ?>" fill="<?= $primary ?>"/>
        <?php if ($variant === 1): ?><path d="M0 83Q100 140 200 83" fill="none" stroke="<?= $primary ?>" stroke-width="2"/>
        <?php elseif ($variant === 2): ?><path d="M0 80C75 127 140 108 200 75" fill="none" stroke="<?= $primary ?>" stroke-width="2"/>
        <?php elseif ($variant === 3): ?><path d="M0 73Q100 149 200 73M0 78Q100 154 200 78" fill="none" stroke="<?= $onPrimary ?>" stroke-opacity=".55" stroke-width="1"/><?php endif; ?>
        <path d="M0 154H11V167H0ZM189 154H200V167H189ZM0 172H11V240H0ZM189 172H200V240H189Z" fill="<?= $primary ?>"/>
    <?php elseif ($layout === 1): ?>
        <path d="<?= $angles[$variant] ?>" fill="<?= $primary ?>"/>
        <?php if ($variant === 0): ?><path d="m0 70 100 35 100-35" fill="none" stroke="<?= $accent ?>" stroke-width="3"/>
        <?php elseif ($variant === 1): ?><path d="m0 60 100 38 100-38M0 67l100 38 100-38" fill="none" stroke="<?= $accent ?>" stroke-width="2"/>
        <?php elseif ($variant === 2): ?><path d="m0 92 200-42v8L0 100Z" fill="<?= $accent ?>"/>
        <?php else: ?><path d="m0 80 55-10 90 24 55-24v7l-55 28-90-17-55 15Z" fill="<?= $accent ?>"/><?php endif; ?>
        <path d="M0 250 40 230 0 230ZM200 250 160 230 200 230Z" fill="<?= $primary ?>"/>
    <?php elseif ($layout === 2): ?>
        <rect x="5" y="5" width="190" height="290" rx="<?= $variant === 2 ? 1 : 6 ?>" fill="none" stroke="<?= $primary ?>" stroke-width="2"/>
        <path d="M8 8H192V72H8Z" fill="<?= $primary ?>"/>
        <?php if ($variant === 0): ?><path d="M8 74H192" stroke="<?= $accent ?>" stroke-width="3"/>
        <?php elseif ($variant === 1): ?><rect x="11" y="11" width="178" height="281" rx="4" fill="none" stroke="<?= $accent ?>" stroke-width="1.5"/>
        <?php elseif ($variant === 2): ?><path d="M5 23V5H25M175 5h20v18M5 277v18h20m150 0h20v-18" fill="none" stroke="<?= $accent ?>" stroke-width="4"/>
        <?php else: ?><path d="M12 79H188M12 284H188" stroke="<?= $accent ?>" stroke-width="2" stroke-dasharray="5 2"/><?php endif; ?>
    <?php elseif ($layout === 3): ?>
        <path d="M0 0H200V65H0Z" fill="<?= $primary ?>"/>
        <?php if ($variant === 0): ?><path d="M0 65H25V300H0Z" fill="<?= $primary ?>"/>
        <?php elseif ($variant === 1): ?><path d="M0 65H20V300H0Z" fill="<?= $primary ?>"/><path d="M23 65h4v235h-4Z" fill="<?= $accent ?>"/>
        <?php elseif ($variant === 2): ?><path d="M0 65H28V130H20V210H28V300H0Z" fill="<?= $primary ?>"/>
        <?php else: ?><path d="M0 65H28L15 300H0Z" fill="<?= $primary ?>"/><path d="M28 65h4L19 300h-4Z" fill="<?= $accent ?>"/><?php endif; ?>
        <path d="M0 282H200V300H0Z" fill="<?= $primary ?>"/>
    <?php else: ?>
        <path d="M0 0H200V65H0Z" fill="<?= $primary ?>"/>
        <?php if ($variant === 0): ?><path d="M0 70H200M0 220H200" stroke="<?= $accent ?>" stroke-width="3"/>
        <?php elseif ($variant === 1): ?><path d="M0 66H125l-15 8H0ZM200 214H75l15-8h110Z" fill="<?= $accent ?>"/>
        <?php elseif ($variant === 2): ?><path d="M0 68h200v5H0ZM0 216h200v5H0Z" fill="<?= $primary ?>"/><path d="M0 76h200" stroke="<?= $accent ?>" stroke-width="2"/>
        <?php else: ?><rect x="5" y="72" width="65" height="65" rx="6" fill="<?= $primary ?>" fill-opacity=".12"/><path d="M0 218h200" stroke="<?= $accent ?>" stroke-width="4"/><?php endif; ?>
        <path d="M0 285H200V300H0Z" fill="<?= $primary ?>"/>
    <?php endif; ?>
</svg>
