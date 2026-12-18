<?php /** @var int $layout @var int $variant */ ?>
<svg class="card-heading-art" viewBox="0 0 200 100" preserveAspectRatio="none" aria-hidden="true">
    <?php if ($layout === 0): ?>
        <?php $curves = ['M0 0H200V78Q100 122 0 78Z', 'M0 0H200V82Q100 116 0 82Z', 'M0 0H200V77C140 98 75 109 0 82Z', 'M0 0H200V75Q100 124 0 75Z']; ?>
        <path d="<?= $curves[$variant] ?>" fill="<?= $accent ?>"/>
        <path d="<?= $curves[$variant] ?>" fill="<?= $primary ?>" transform="translate(0 -3)"/>
    <?php elseif ($layout === 1): ?>
        <?php $angles = ['M0 0H200V80L100 100 0 80Z', 'M0 0H200V78L100 98 0 78Z', 'M0 0H200V75L0 100Z', 'M0 0H200V80L145 100 55 86 0 98Z']; ?>
        <path d="<?= $angles[$variant] ?>" fill="<?= $accent ?>"/>
        <path d="<?= $angles[$variant] ?>" fill="<?= $primary ?>" transform="translate(0 -3)"/>
    <?php else: ?>
        <path d="M0 0H200V100H0Z" fill="<?= $primary ?>"/>
        <?php if ($layout === 2): ?>
            <path d="M0 98H200" stroke="<?= $accent ?>" stroke-width="3" stroke-dasharray="<?= $variant === 3 ? '5 2' : 'none' ?>"/>
        <?php elseif ($layout === 4 && $variant > 0): ?>
            <path d="M0 96H200" stroke="<?= $accent ?>" stroke-width="<?= $variant + 1 ?>"/>
        <?php endif; ?>
    <?php endif; ?>
</svg>
