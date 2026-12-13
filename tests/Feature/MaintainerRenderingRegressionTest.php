<?php

declare(strict_types=1);

use Odden\MailBuilder\Compilers\EmailSlotCompiler;
use Odden\MailBuilder\Data\EmailDocument;
use Odden\MailBuilder\Data\EmailSlot;
use Odden\MailBuilder\Enums\SlotType;

it('resolves slot direction from options, theme and configured defaults', function (): void {
    $compiler = new EmailSlotCompiler(app('view'), ['direction' => 'rtl']);
    $slot = new EmailSlot(type: SlotType::TwoColumn, data: ['left_title' => 'First', 'right_title' => 'Second']);

    expect($compiler->compileSlot($slot))->toContain('class="stack-column" dir="rtl"');
    expect($compiler->compileSlot($slot, ['direction' => 'ltr']))->toContain('class="stack-column" dir="ltr"');
    expect($compiler->compileSlot($slot, ['direction' => 'ltr'], ['direction' => 'rtl']))->toContain('class="stack-column" dir="rtl"');
    expect($compiler->compileSlot($slot, [], ['direction' => 'invalid']))->toContain('class="stack-column" dir="ltr"');
});

it('keeps column order and text direction independent', function (string $direction, bool $reverse, string $first, string $second, string $outer): void {
    $slot = new EmailSlot(type: SlotType::TwoColumn, data: [
        'left_title' => 'First',
        'right_title' => 'Second',
        'reverse_stack_on_mobile' => $reverse,
    ]);
    $html = app(EmailSlotCompiler::class)->compileSlot($slot, ['direction' => $direction]);

    preg_match_all('/width="48%" align="(left|right)" class="stack-column" dir="(ltr|rtl)"/', $html, $matches);

    expect($matches[1])->toBe([$first, $second])
        ->and($matches[2])->toBe([$direction, $direction])
        ->and($html)->toContain('class="mobile-padding" dir="'.$outer.'"');
})->with([
    'ltr normal' => ['ltr', false, 'left', 'right', 'ltr'],
    'ltr reversed' => ['ltr', true, 'right', 'left', 'rtl'],
    'rtl normal' => ['rtl', false, 'right', 'left', 'rtl'],
    'rtl reversed' => ['rtl', true, 'left', 'right', 'ltr'],
]);

it('scopes dark colors to compatible body text and preserves cards and custom backgrounds', function (): void {
    $document = new EmailDocument(theme: [
        'dark_content_background_color' => '#1e293b',
        'dark_text_color' => '#e2e8f0',
    ]);
    $document->append(SlotType::BodyText, ['content' => '<p>Default text</p>']);
    $document->append(SlotType::BodyText, ['content' => '<p>Custom text</p>', 'bg_color' => '#ffffff']);
    $document->append(SlotType::TwoColumn, ['left_title' => 'Card', 'left_body' => 'Card text']);
    $html = app(EmailSlotCompiler::class)->compileDocument($document);

    expect($html)->toContain('.ome-dark-content { background-color: #1e293b !important; }')
        ->toContain('.ome-dark-text { color: #e2e8f0 !important; }')
        ->not->toContain('body, p { color:');
    expect(substr_count($html, 'class="ome-dark-content"'))->toBe(1);
    expect(substr_count($html, 'class="mobile-padding ome-dark-text"'))->toBe(1);
});

it('does not mark unpaired or invalid dark colors', function (array $theme): void {
    $document = new EmailDocument(theme: $theme);
    $document->append(SlotType::BodyText, ['content' => '<p>Default text</p>']);

    expect(app(EmailSlotCompiler::class)->compileDocument($document))
        ->not->toContain('ome-dark-content')
        ->not->toContain('ome-dark-text');
})->with([
    'default' => [[]],
    'foreground only' => [['dark_text_color' => '#ffffff']],
    'background only' => [['dark_content_background_color' => '#000000']],
    'invalid foreground' => [['dark_text_color' => 'red; } body { display:none', 'dark_content_background_color' => '#000000']],
]);

it('preserves rich content that cannot safely inherit paired dark colors', function (string $content): void {
    $document = new EmailDocument(theme: [
        'dark_content_background_color' => '#1e293b',
        'dark_text_color' => '#e2e8f0',
    ]);
    $document->append(SlotType::BodyText, ['content' => $content]);

    expect(app(EmailSlotCompiler::class)->compileDocument($document))
        ->not->toContain('class="ome-dark-content"')
        ->not->toContain('class="mobile-padding ome-dark-text"');
})->with([
    'heading' => ['<h2>Heading</h2><p>Paragraph</p>'],
    'link' => ['<p><a href="https://example.com">Link</a></p>'],
    'inline color' => ['<p><span style="color:#111827">Styled text</span></p>'],
    'custom class' => ['<p class="custom">Custom text</p>'],
    'font color' => ['<font color="#111827">Colored text</font>'],
]);

it('allows simple lists and emphasis to inherit paired dark colors', function (): void {
    $document = new EmailDocument(theme: [
        'dark_content_background_color' => '#1e293b',
        'dark_text_color' => '#e2e8f0',
    ]);
    $document->append(SlotType::BodyText, ['content' => '<ul><li><strong>Item</strong></li></ul>']);

    expect(app(EmailSlotCompiler::class)->compileDocument($document))
        ->toContain('class="ome-dark-content"')
        ->toContain('class="mobile-padding ome-dark-text"');
});

it('rejects unsafe dark colors when rendering the layout directly', function (): void {
    $html = view('mail-builder::layout', [
        'content' => '',
        'previewText' => '',
        'subject' => 'Fixture',
        'theme' => [
            'dark_background_color' => 'red; } body { display:none',
            'dark_text_color' => '#ffffff',
            'dark_content_background_color' => 'red; } body { display:none',
        ],
    ])->render();

    expect($html)->not->toContain('display:none')->not->toContain('prefers-color-scheme: dark');
});
