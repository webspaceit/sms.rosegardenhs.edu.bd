<?php /** @var int $layout @var int $variant */ ?>
<svg class="card-art" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
    <?php if ($layout === 0): ?>
        <path d="M0 154H11V167H0ZM189 154H200V167H189ZM0 172H11V240H0ZM189 172H200V240H189Z" fill="<?= $primary ?>"/>
    <?php elseif ($layout === 1): ?>
        <path d="M0 250 40 230 0 230ZM200 250 160 230 200 230Z" fill="<?= $primary ?>"/>
    <?php elseif ($layout === 2): ?>
        <rect x="5" y="5" width="190" height="290" rx="<?= $variant === 2 ? 1 : 6 ?>" fill="none" stroke="<?= $primary ?>" stroke-width="2"/>
        <?php if ($variant === 1): ?><rect x="11" y="11" width="178" height="281" rx="4" fill="none" stroke="<?= $accent ?>" stroke-width="1.5"/>
        <?php elseif ($variant === 2): ?><path d="M5 23V5H25M175 5h20v18M5 277v18h20m150 0h20v-18" fill="none" stroke="<?= $accent ?>" stroke-width="4"/>
        <?php elseif ($variant === 3): ?><path d="M12 284H188" stroke="<?= $accent ?>" stroke-width="2" stroke-dasharray="5 2"/><?php endif; ?>
    <?php elseif ($layout === 3): ?>
        <?php if ($variant === 0): ?><path d="M0 0H25V300H0Z" fill="<?= $primary ?>"/>
        <?php elseif ($variant === 1): ?><path d="M0 0H20V300H0Z" fill="<?= $primary ?>"/><path d="M23 0h4v300h-4Z" fill="<?= $accent ?>"/>
        <?php elseif ($variant === 2): ?><path d="M0 0H28V130H20V210H28V300H0Z" fill="<?= $primary ?>"/>
        <?php else: ?><path d="M0 0H28L15 300H0Z" fill="<?= $primary ?>"/><path d="M28 0h4L19 300h-4Z" fill="<?= $accent ?>"/><?php endif; ?>
    <?php else: ?>
        <?php if ($variant === 0): ?><path d="M0 220H200" stroke="<?= $accent ?>" stroke-width="3"/>
        <?php elseif ($variant === 1): ?><path d="M200 214H75l15-8h110Z" fill="<?= $accent ?>"/>
        <?php elseif ($variant === 2): ?><path d="M0 216h200v5H0Z" fill="<?= $primary ?>"/>
        <?php else: ?><rect x="5" y="72" width="65" height="65" rx="6" fill="<?= $primary ?>" fill-opacity=".12"/><path d="M0 218h200" stroke="<?= $accent ?>" stroke-width="4"/><?php endif; ?>
    <?php endif; ?>
</svg>
