@php
    $content = $data['content'] ?? '';
    $align = $data['align'] ?? 'left';
    $bgColor = $data['bg_color'] ?? ($theme['content_background_color'] ?? '#ffffff');
    $paddingTop = $data['padding_top'] ?? 24;
    $paddingBottom = $data['padding_bottom'] ?? 24;
    $darkText = $theme['dark_text_color'] ?? null;
    $darkBackground = $theme['dark_content_background_color'] ?? null;
    // Only simple, unstyled rich text inherits the theme foreground reliably.
    // Headings, links, custom classes and inline styles keep their original background.
    $simpleMarkup = is_string($content)
        && ! str_contains((string) preg_replace('/<\/?(?:p|br|strong|b|em|i|u|s|small|sup|sub|ul|ol|li|blockquote)\s*\/?>/i', '', $content), '<');
    $useDarkColors = $simpleMarkup && ! isset($data['bg_color'])
        && is_string($darkText) && \Odden\MailBuilder\Support\SafeColor::for($darkText) !== null
        && is_string($darkBackground) && \Odden\MailBuilder\Support\SafeColor::for($darkBackground) !== null;
@endphp

<table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0"{!! $useDarkColors ? ' class="ome-dark-content"' : '' !!} style="background-color: {{ $bgColor }};">
    <tr>
        <td style="padding: {{ $paddingTop }}px 32px {{ $paddingBottom }}px 32px; font-size: 15px; line-height: 1.65; color: {{ $theme['text_color'] ?? '#334155' }}; text-align: {{ $align }};" class="mobile-padding{{ $useDarkColors ? ' ome-dark-text' : '' }}">
            {!! $content !!}
        </td>
    </tr>
</table>
