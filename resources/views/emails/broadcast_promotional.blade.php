<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $campaign->title }}</title>
    <!--[if mso]>
    <style type="text/css">
        body, table, td {font-family: Arial, Helvetica, sans-serif !important;}
    </style>
    <![endif]-->
    <style type="text/css">
        .ql-align-center { text-align: center !important; }
        .ql-align-right { text-align: right !important; }
        .ql-align-justify { text-align: justify !important; }
        .ql-size-small { font-size: 11px !important; }
        .ql-size-large { font-size: 18px !important; }
        .ql-size-huge { font-size: 24px !important; }
        .rich-content h1 { font-size: 24px !important; font-weight: 800 !important; color: #0f172a !important; margin: 16px 0 8px 0 !important; }
        .rich-content h2 { font-size: 20px !important; font-weight: 700 !important; color: #0f172a !important; margin: 14px 0 6px 0 !important; }
        .rich-content h3 { font-size: 16px !important; font-weight: 700 !important; color: #0f172a !important; margin: 12px 0 6px 0 !important; }
        .rich-content p { margin: 0 0 12px 0 !important; line-height: 1.7 !important; }
        .rich-content ul, .rich-content ol { padding-left: 20px !important; margin: 10px 0 !important; }
        .rich-content a { color: #2563eb !important; text-decoration: underline !important; }
    </style>
</head>
<body style="margin: 0; padding: 24px 10px; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale;">
    
    <!-- Outer Wrapper -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center">
                
                <!-- Main Container (600px Max) -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06);">
                    
                    <!-- Top Brand Bar -->
                    <tr>
                        <td style="padding: 24px 28px 18px 28px; background-color: #ffffff; border-bottom: 1px solid #f1f5f9; text-align: center;">
                            <a href="{{ url('/') }}" target="_blank" style="text-decoration: none; display: inline-block;">
                                <img src="{{ default_site_logo() }}" alt="{{ setting('site_name', 'DigiGo') }}" style="max-height: 42px; max-width: 170px; object-fit: contain; display: block; margin: 0 auto;">
                            </a>
                        </td>
                    </tr>

                    <!-- Hero Banner -->
                    <tr>
                        <td style="padding: 28px 28px 22px 28px; background: linear-gradient(180deg, #eff6ff 0%, #ffffff 100%); text-align: center; border-bottom: 1px solid #f1f5f9;">
                            
                            <!-- Pill Badge -->
                            <div style="display: inline-block; background-color: #dbeafe; color: #1e40af; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; padding: 4px 14px; border-radius: 9999px; margin-bottom: 14px;">
                                ⚡ Special Announcement
                            </div>

                            <!-- Main Title -->
                            <h1 style="margin: 0 0 10px 0; font-size: 23px; font-weight: 800; color: #0f172a; line-height: 1.35; letter-spacing: -0.4px;">
                                {{ $campaign->title }}
                            </h1>

                            <!-- Short Description / Subheading -->
                            @if(!empty($campaign->short_description))
                                <p style="margin: 0; font-size: 14px; color: #475569; line-height: 1.6; max-width: 500px; display: inline-block;">
                                    {{ $campaign->short_description }}
                                </p>
                            @endif
                        </td>
                    </tr>

                    <!-- Main Body Message -->
                    <tr>
                        <td style="padding: 28px 28px 20px 28px;">
                            
                            <!-- Rich Text Description Content (if provided) -->
                            @php
                                $cleanDesc = trim(strip_tags($campaign->description ?? ''));
                            @endphp
                            @if(!empty($cleanDesc))
                                <div class="rich-content" style="color: #334155; font-size: 14.5px; line-height: 1.8; margin-bottom: 24px;">
                                    {!! $campaign->formatted_description !!}
                                </div>
                            @endif

                            <!-- Promotional Products Showcase (if attached) -->
                            @if(isset($products) && $products->isNotEmpty())
                                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                                    
                                    <div style="text-align: center; margin-bottom: 18px;">
                                        <span style="display: inline-block; background-color: #f8fafc; color: #2563eb; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; padding: 5px 14px; border-radius: 9999px; border: 1px solid #e2e8f0;">
                                            🔥 Featured Exclusive Deals
                                        </span>
                                    </div>

                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; table-layout: fixed; border-collapse: separate;">
                                        @foreach($products->values()->chunk(2) as $row)
                                            @php
                                                $rowItems = $row->values();
                                                $prod1 = $rowItems->get(0);
                                                $prod2 = $rowItems->get(1);
                                            @endphp
                                            @if($prod1)
                                                <tr>
                                                    <!-- Product 1 -->
                                                    <td width="48%" valign="top" style="width: 48%; min-width: 48%; max-width: 48%; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 12px; box-sizing: border-box; text-align: left;">
                                                        <div style="text-align: center; background-color: #f8fafc; border-radius: 8px; padding: 10px; margin-bottom: 10px; height: 110px; line-height: 110px;">
                                                            <a href="{{ route('product.show', $prod1->slug) }}" target="_blank" style="text-decoration: none; display: inline-block; vertical-align: middle; max-height: 100px;">
                                                                @if($prod1->thumbnail_url)
                                                                    <img src="{{ $prod1->thumbnail_url }}" alt="{{ Str::limit($prod1->name, 20) }}" style="max-height: 95px; max-width: 100%; border-radius: 6px; object-fit: contain; margin: 0 auto; display: inline-block; vertical-align: middle; border: 0;">
                                                                @else
                                                                    <span style="font-size: 28px; line-height: 1;">📦</span>
                                                                @endif
                                                            </a>
                                                        </div>

                                                        <div style="margin-bottom: 6px;">
                                                            <span style="font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; padding: 2px 7px; border-radius: 4px; display: inline-block; {{ $prod1->product_type === 'digital' ? 'background-color: #eff6ff; color: #2563eb;' : 'background-color: #ecfdf5; color: #059669;' }}">
                                                                {{ $prod1->product_type === 'digital' ? '⚡ Digital License' : '📦 Physical Item' }}
                                                            </span>
                                                        </div>

                                                        <h4 style="margin: 0 0 8px 0; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.35; height: 35px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                                            <a href="{{ route('product.show', $prod1->slug) }}" target="_blank" style="color: #0f172a; text-decoration: none;">
                                                                {{ Str::limit($prod1->name, 40) }}
                                                            </a>
                                                        </h4>

                                                        <div style="margin-bottom: 12px; height: 22px; line-height: 22px; overflow: hidden;">
                                                            <span style="font-size: 15px; font-weight: 800; color: #0f172a;">
                                                                ৳{{ number_format($prod1->effective_price, 2) }}
                                                            </span>
                                                            @if($prod1->old_price && $prod1->old_price > $prod1->effective_price)
                                                                <span style="font-size: 11px; color: #94a3b8; text-decoration: line-through; margin-left: 3px;">
                                                                    ৳{{ number_format($prod1->old_price, 2) }}
                                                                </span>
                                                                @php
                                                                    $d1 = round((($prod1->old_price - $prod1->effective_price) / $prod1->old_price) * 100);
                                                                @endphp
                                                                <span style="font-size: 9px; font-weight: 800; background-color: #dcfce7; color: #15803d; padding: 2px 5px; border-radius: 4px; margin-left: 3px;">
                                                                    -{{ $d1 }}%
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <a href="{{ route('product.show', $prod1->slug) }}" target="_blank" style="display: block; text-align: center; background-color: #2563eb; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 9px 8px; border-radius: 8px; text-decoration: none; white-space: nowrap;">
                                                            View Deal & Order →
                                                        </a>
                                                    </td>

                                                    <!-- 4% Spacer Column -->
                                                    <td width="4%" style="width: 4%; min-width: 4%; max-width: 4%;">&nbsp;</td>

                                                    <!-- Product 2 (or empty cell) -->
                                                    @if($prod2)
                                                        <td width="48%" valign="top" style="width: 48%; min-width: 48%; max-width: 48%; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 12px; box-sizing: border-box; text-align: left;">
                                                            <div style="text-align: center; background-color: #f8fafc; border-radius: 8px; padding: 10px; margin-bottom: 10px; height: 110px; line-height: 110px;">
                                                                <a href="{{ route('product.show', $prod2->slug) }}" target="_blank" style="text-decoration: none; display: inline-block; vertical-align: middle; max-height: 100px;">
                                                                    @if($prod2->thumbnail_url)
                                                                        <img src="{{ $prod2->thumbnail_url }}" alt="{{ Str::limit($prod2->name, 20) }}" style="max-height: 95px; max-width: 100%; border-radius: 6px; object-fit: contain; margin: 0 auto; display: inline-block; vertical-align: middle; border: 0;">
                                                                    @else
                                                                        <span style="font-size: 28px; line-height: 1;">📦</span>
                                                                    @endif
                                                                </a>
                                                            </div>

                                                            <div style="margin-bottom: 6px;">
                                                                <span style="font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; padding: 2px 7px; border-radius: 4px; display: inline-block; {{ $prod2->product_type === 'digital' ? 'background-color: #eff6ff; color: #2563eb;' : 'background-color: #ecfdf5; color: #059669;' }}">
                                                                    {{ $prod2->product_type === 'digital' ? '⚡ Digital License' : '📦 Physical Item' }}
                                                                </span>
                                                            </div>

                                                            <h4 style="margin: 0 0 8px 0; font-size: 13px; font-weight: 700; color: #0f172a; line-height: 1.35; height: 35px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                                                <a href="{{ route('product.show', $prod2->slug) }}" target="_blank" style="color: #0f172a; text-decoration: none;">
                                                                    {{ Str::limit($prod2->name, 40) }}
                                                                </a>
                                                            </h4>

                                                            <div style="margin-bottom: 12px; height: 22px; line-height: 22px; overflow: hidden;">
                                                                <span style="font-size: 15px; font-weight: 800; color: #0f172a;">
                                                                    ৳{{ number_format($prod2->effective_price, 2) }}
                                                                </span>
                                                                @if($prod2->old_price && $prod2->old_price > $prod2->effective_price)
                                                                    <span style="font-size: 11px; color: #94a3b8; text-decoration: line-through; margin-left: 3px;">
                                                                        ৳{{ number_format($prod2->old_price, 2) }}
                                                                    </span>
                                                                    @php
                                                                        $d2 = round((($prod2->old_price - $prod2->effective_price) / $prod2->old_price) * 100);
                                                                    @endphp
                                                                    <span style="font-size: 9px; font-weight: 800; background-color: #dcfce7; color: #15803d; padding: 2px 5px; border-radius: 4px; margin-left: 3px;">
                                                                        -{{ $d2 }}%
                                                                    </span>
                                                                @endif
                                                            </div>

                                                            <a href="{{ route('product.show', $prod2->slug) }}" target="_blank" style="display: block; text-align: center; background-color: #2563eb; color: #ffffff; font-size: 11.5px; font-weight: 700; padding: 9px 8px; border-radius: 8px; text-decoration: none; white-space: nowrap;">
                                                                View Deal & Order →
                                                            </a>
                                                        </td>
                                                    @else
                                                        <td width="48%" style="width: 48%; min-width: 48%; max-width: 48%;">&nbsp;</td>
                                                    @endif
                                                </tr>
                                                <tr><td height="16" colspan="3" style="height: 16px; line-height: 16px; font-size: 1px;">&nbsp;</td></tr>
                                            @endif
                                        @endforeach
                                    </table>
                                </div>
                            @endif

                            <!-- Primary Storefront / Campaign CTA Button -->
                            @php
                                $firstProduct = isset($products) && $products->isNotEmpty() ? $products->first() : null;
                                $mainCtaUrl = !empty($campaign->action_url) 
                                    ? (str_starts_with($campaign->action_url, 'http') ? $campaign->action_url : url($campaign->action_url))
                                    : ($firstProduct ? route('product.show', $firstProduct->slug) : url('/'));
                            @endphp
                            <div style="text-align: center; margin: 30px 0 12px 0;">
                                <a href="{{ $mainCtaUrl }}" target="_blank" style="background: linear-gradient(135deg, #1d4ed8, #2563eb); color: #ffffff; padding: 14px 34px; font-size: 14px; font-weight: 700; text-decoration: none; border-radius: 10px; display: inline-block; box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35); letter-spacing: 0.2px;">
                                    🛍️ Explore Deals on DigiGo →
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Trust Pillars -->
                    <tr>
                        <td style="padding: 16px 24px; background-color: #f8fafc; border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="33%" align="center" style="font-size: 11px; color: #475569; font-weight: 700;">
                                        ⚡ Instant Delivery
                                    </td>
                                    <td width="34%" align="center" style="font-size: 11px; color: #475569; font-weight: 700; border-left: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0;">
                                        🛡️ 100% Genuine
                                    </td>
                                    <td width="33%" align="center" style="font-size: 11px; color: #475569; font-weight: 700;">
                                        💬 24/7 Support
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 24px 28px; background-color: #f8fafc; text-align: center; font-size: 11.5px; color: #64748b; line-height: 1.65;">
                            <p style="margin: 0 0 6px 0;">
                                © {{ date('Y') }} <strong>{{ setting('site_name', 'DigiGo') }}</strong>. All rights reserved.
                            </p>
                            <p style="margin: 0 0 10px 0; color: #94a3b8; font-size: 11px;">
                                Bangladesh's trusted platform for digital subscriptions, tools, and genuine electronics.
                            </p>
                            <p style="margin: 0; font-size: 11px;">
                                Don't want promotional emails? 
                                <a href="{{ $unsubscribeUrl }}" target="_blank" style="color: #2563eb; text-decoration: underline; font-weight: 600;">
                                    Unsubscribe here
                                </a>
                            </p>
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>

</body>
</html>
