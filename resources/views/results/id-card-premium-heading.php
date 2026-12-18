<svg class="card-heading-art" viewBox="0 0 200 100" preserveAspectRatio="none" aria-hidden="true">
    <?php if ($layout === 5): ?>
        <path d="M0 0H200V85L150 100H50L0 85Z" fill="url(#<?= $artId ?>-header)"/>
        <path d="m0 82 50 15h100l50-15" fill="none" stroke="url(#<?= $artId ?>-foil)" stroke-width="2.5"/>
        <g fill="none" stroke="<?= $foil ?>" stroke-opacity=".65">
            <?php for ($i = 0; $i < 5; $i++): ?>
                <path d="M<?= 3 + $i * 4 ?> 0v<?= 27 - $i * 4 ?>l<?= 8 + $i * 2 ?> 9"/>
                <path d="M<?= 197 - $i * 4 ?> 0v<?= 27 - $i * 4 ?>l-<?= 8 + $i * 2 ?> 9"/>
            <?php endfor; ?>
        </g>
    <?php elseif ($layout === 6): ?>
        <path d="M0 0H200V77Q100 119 0 77Z" fill="url(#<?= $artId ?>-header)"/>
        <path d="M0 76Q100 118 200 76" fill="none" stroke="url(#<?= $artId ?>-foil)" stroke-width="2.5"/>
        <g fill="none" stroke="<?= $foil ?>" stroke-opacity=".6" stroke-width="1.2">
            <path d="M3 65Q25 34 16 8M197 65Q175 34 184 8"/>
            <path d="M13 48Q3 39 6 28q12 5 7 20m5-15q-3-16 8-22 4 13-8 22M187 48q10-9 7-20-12 5-7 20m-5-15q3-16-8-22-4 13 8 22"/>
        </g>
    <?php elseif ($layout === 7): ?>
        <path d="M0 0H200V88L0 100Z" fill="url(#<?= $artId ?>-header)"/>
        <path d="M0 97 200 85" stroke="url(#<?= $artId ?>-foil)" stroke-width="3"/>
        <path d="m145 0 55 0-22 72-25 3Z" fill="<?= $foil ?>" fill-opacity=".12"/>
        <path d="m158 0 42 0-12 38-28 20Z" fill="#fff" fill-opacity=".08"/>
    <?php else: ?>
        <path d="M0 0H200V92H0Z" fill="url(#<?= $artId ?>-header)"/>
        <path d="M0 91H200" stroke="url(#<?= $artId ?>-foil)" stroke-width="3"/>
        <path d="M5 12 12 5h24M195 12l-7-7h-24M5 78l7 7h24m159-7-7 7h-24" fill="none" stroke="<?= $foil ?>" stroke-width="1.5"/>
    <?php endif; ?>
</svg>
