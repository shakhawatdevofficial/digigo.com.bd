<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Completed - {{ $order->order_number }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; line-height: 1.6;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; padding: 30px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #059669, #0d9488); padding: 32px 30px; text-align: center;">
                            <h1 style="color: #ffffff; margin: 0 0 8px 0; font-size: 24px; font-weight: 800; letter-spacing: -0.5px;">
                                {{ setting('site_name', 'DigiGo') }}
                            </h1>
                            <p style="color: #ccfbf1; margin: 0; font-size: 14px; font-weight: 500;">
                                @if($order->hasDigitalItems() && !$order->hasPhysicalItems())
                                    Service Activated & Order Completed
                                @elseif($order->hasPhysicalItems() && !$order->hasDigitalItems())
                                    Order Delivered Successfully
                                @else
                                    Order Delivered & Service Activated
                                @endif
                            </p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding: 30px;">
                            <!-- Big Status Card -->
                            <div style="background-color: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 20px; margin-bottom: 24px; text-align: center;">
                                <div style="display: inline-block; width: 44px; height: 44px; line-height: 44px; border-radius: 50%; background-color: #10b981; color: #ffffff; font-size: 22px; font-weight: bold; margin-bottom: 10px;">
                                    ✓
                                </div>
                                <h2 style="color: #065f46; font-size: 19px; margin: 0 0 6px 0; font-weight: 800;">
                                    @if($order->hasDigitalItems() && !$order->hasPhysicalItems())
                                        Your Service Has Been Activated!
                                    @elseif($order->hasPhysicalItems() && !$order->hasDigitalItems())
                                        Your Order Has Been Delivered!
                                    @else
                                        Order Completed & Service Activated!
                                    @endif
                                </h2>
                                <p style="color: #047857; margin: 0; font-size: 13px;">
                                    Order Number: <strong>#{{ $order->order_number }}</strong>
                                </p>
                            </div>

                            <!-- Greeting -->
                            <p style="font-size: 14px; color: #475569; margin: 0 0 20px 0;">
                                Hello <strong>{{ $order->customer_name }}</strong>,<br>
                                We are happy to let you know that your order <strong>#{{ $order->order_number }}</strong> has been officially marked as <strong>Completed</strong> by our team.
                            </p>

                            <!-- Special Digital Subscription Notice Box (if contains digital products) -->
                            @if($order->hasDigitalItems())
                                <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 18px; margin-bottom: 24px;">
                                    <h3 style="color: #1e40af; font-size: 14px; margin: 0 0 8px 0; font-weight: 800; display: flex; align-items: center;">
                                        ⚡ Access Your Digital Services & Credentials
                                    </h3>
                                    <p style="color: #1e3a8a; font-size: 13px; margin: 0 0 14px 0; line-height: 1.5;">
                                        আপনার অর্ডারকৃত ডিজিটাল প্রোডাক্ট বা সাবস্ক্রিপশন সার্ভিস চালু করে দেওয়া হয়েছে। লগইন ক্রেডেনশিয়াল, লাইসেন্স কি এবং অ্যাক্টিভেশন সংক্রান্ত বিস্তারিত তথ্য আপনার <strong>Dashboard</strong> অথবা <strong>My Subscriptions</strong> পেইজে দেখতে পাবেন।
                                    </p>
                                    <div style="text-align: center;">
                                        <a href="{{ route('user.subscriptions') }}" style="display: inline-block; background-color: #2563eb; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700; padding: 10px 22px; border-radius: 6px; box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);">
                                            Check My Subscriptions &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endif

                            <!-- Physical Parcel Notice Box (if contains physical products) -->
                            @if($order->hasPhysicalItems())
                                <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 24px;">
                                    <h3 style="color: #0f172a; font-size: 13px; margin: 0 0 6px 0; font-weight: 700;">
                                        📦 Delivery Address
                                    </h3>
                                    <p style="color: #475569; font-size: 12px; margin: 0; line-height: 1.5;">
                                        {{ $order->street_address }}, {{ $order->district }}, {{ $order->division }} {{ $order->postal_code }}<br>
                                        Recipient: {{ $order->customer_name }} ({{ $order->customer_phone }})
                                    </p>
                                </div>
                            @endif

                            <!-- Items Summary -->
                            <h3 style="font-size: 14px; color: #0f172a; margin: 0 0 12px 0; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                                Order Items Summary
                            </h3>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 24px; border-collapse: collapse; font-size: 13px;">
                                <thead>
                                    <tr style="background-color: #f8fafc; text-align: left; color: #64748b;">
                                        <th style="padding: 10px; border-bottom: 1px solid #e2e8f0;">Item</th>
                                        <th style="padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: center;">Qty</th>
                                        <th style="padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: right;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->items as $item)
                                        <tr>
                                            <td style="padding: 10px; border-bottom: 1px solid #f1f5f9; color: #1e293b;">
                                                <strong>{{ $item->title }}</strong>
                                                <div style="font-size: 11px; color: #64748b; text-transform: capitalize;">
                                                    Type: {{ $item->product_type }}
                                                </div>
                                            </td>
                                            <td style="padding: 10px; border-bottom: 1px solid #f1f5f9; text-align: center; color: #475569;">
                                                {{ $item->quantity }}
                                            </td>
                                            <td style="padding: 10px; border-bottom: 1px solid #f1f5f9; text-align: right; color: #0f172a; font-weight: 600;">
                                                ৳{{ number_format($item->subtotal ?: ($item->unit_price * $item->quantity), 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            <!-- Order Meta Info -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 24px; font-size: 13px;">
                                <tr>
                                    <td style="padding: 4px 8px; color: #64748b; width: 40%;"><strong>Payment Method:</strong></td>
                                    <td style="padding: 4px 8px; color: #0f172a; text-transform: uppercase; font-weight: 700;">
                                        {{ $order->payment_method === 'cod' ? 'Cash on Delivery (COD)' : 'Online Payment (' . ($order->dgepay_channel ?? 'Instant') . ')' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 8px; color: #64748b;"><strong>Payment Status:</strong></td>
                                    <td style="padding: 4px 8px; color: {{ $order->payment_status === 'paid' ? '#059669' : '#d97706' }}; font-weight: 700; text-transform: uppercase;">
                                        {{ $order->payment_status }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 8px; color: #64748b;"><strong>Total Paid / Amount:</strong></td>
                                    <td style="padding: 4px 8px; color: #0f172a; font-weight: 800; font-size: 14px;">
                                        ৳{{ number_format($order->total, 2) }}
                                    </td>
                                </tr>
                            </table>

                            <!-- Buttons -->
                            <div style="text-align: center; margin-bottom: 24px;">
                                <a href="{{ route('user.orders.invoice', $order->id) }}" style="display: inline-block; background-color: #0f172a; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: 700; padding: 11px 24px; border-radius: 6px; margin: 0 4px;">
                                    View Printable Invoice
                                </a>
                                <a href="{{ route('user.dashboard') }}" style="display: inline-block; background-color: #f1f5f9; color: #334155; text-decoration: none; font-size: 13px; font-weight: 700; padding: 11px 24px; border-radius: 6px; margin: 0 4px; border: 1px solid #cbd5e1;">
                                    My Dashboard
                                </a>
                            </div>

                            <!-- Support Help Note -->
                            <p style="font-size: 12px; color: #64748b; text-align: center; margin: 0;">
                                Need any assistance? Feel free to reach out to our 24/7 customer support via WhatsApp at 
                                <strong>{{ setting('topbar_whatsapp_phone', '+8801600793325') }}</strong> or through our Support Tickets.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #0f172a; padding: 20px 30px; text-align: center; color: #94a3b8; font-size: 12px;">
                            <p style="margin: 0 0 6px 0;">
                                &copy; {{ date('Y') }} {{ setting('site_name', 'DigiGo') }}. All rights reserved.
                            </p>
                            <p style="margin: 0; color: #64748b; font-size: 11px;">
                                You received this email because you placed an order at {{ config('app.url') }}.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>

