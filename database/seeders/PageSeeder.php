<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'status' => 'active',
                'details' => '<h2>Privacy Policy</h2><p>At <strong>DigiGo</strong>, accessible from digigo.com.bd, one of our main priorities is the privacy of our visitors. This Privacy Policy document contains types of information that is collected and recorded by DigiGo and how we use it.</p><h3>Information We Collect</h3><p>The personal information that you are asked to provide, and the reasons why you are asked to provide it, will be made clear to you at the point we ask you to provide your personal information.</p><ul><li>Name and contact information including email address and phone number</li><li>Billing details for processing software licenses, gift cards and physical orders</li><li>Account preferences and communication history</li></ul><h3>How We Use Your Information</h3><p>We use the information we collect in various ways, including to provide, operate, and maintain our website, process your transactions, communicate with you for customer service, and prevent fraud.</p>',
            ],
            [
                'title' => 'Refund Policy',
                'slug' => 'refund-policy',
                'status' => 'active',
                'details' => '<h2>Refund & Return Policy</h2><p>Thank you for shopping at <strong>DigiGo</strong>. We strive to provide only genuine software licenses, digital items, and premium tech gadgets.</p><h3>Digital Products & Subscriptions</h3><p>Due to the nature of digital software keys and account credentials, refunds are eligible only if the delivered license key or digital credential is confirmed to be defective or unusable upon receipt, and our technical support team cannot resolve the issue within 24 hours.</p><h3>Physical Products</h3><p>If you receive a damaged, defective or incorrect physical item, please contact our support team within 3 days of delivery with unboxing proof. Replacements or full refunds will be issued promptly after verification.</p>',
            ],
            [
                'title' => 'Delivery Policy',
                'slug' => 'delivery-policy',
                'status' => 'active',
                'details' => '<h2>Delivery Information & Policy</h2><p>We ensure fast, reliable delivery for both digital licenses and physical tech gadgets across Bangladesh.</p><h3>Instant Digital Delivery</h3><p>Digital subscriptions, account accesses, and software license keys are delivered instantly or within 15–60 minutes directly to your DigiGo user dashboard and via registered email/SMS.</p><h3>Physical Shipping</h3><p>Physical orders are dispatched within 24 hours via reliable courier partners. Standard delivery takes 24–48 hours inside Dhaka and 48–72 hours nationwide outside Dhaka.</p>',
            ],
            [
                'title' => 'Support & FAQ',
                'slug' => 'support-faq',
                'status' => 'active',
                'details' => '<h2>Support & Frequently Asked Questions (FAQ)</h2><p>Have questions or need assistance? Here are the most common questions answered by our support specialists.</p><h3>How do I receive my digital product after payment?</h3><p>Once your payment is confirmed, go to your <strong>User Dashboard &gt; Subscriptions / Downloads</strong>. Your login credentials or license key will be displayed immediately alongside step-by-step activation instructions.</p><h3>Are your software subscriptions 100% genuine?</h3><p>Yes, all digital software licenses, AI tool subscriptions, and premium keys provided by DigiGo are 100% genuine and verified with guaranteed 24/7 technical support.</p><h3>How can I reach support if I need help?</h3><p>You can create a Support Ticket from your dashboard or message us directly via our 24/7 WhatsApp customer helpline.</p>',
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(['slug' => $page['slug']], $page);
        }
    }
}
