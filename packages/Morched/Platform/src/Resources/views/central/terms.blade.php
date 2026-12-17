@extends('morched::layouts.public', ['title' => 'Terms of use'])

@section('content')
<div class="m-card">
    <h1>Terms of use</h1>
    <p class="m-lead">Version {{ $termsVersion }}. DRAFT: to be reviewed by a Tunisian lawyer before going live.</p>

    <h2>1. The service</h2>
    <p>{{ config('morched.brand.name') }} rents you an online shop (software and hosting) under a subdomain of {{ config('morched.base_domain') }}. You build and run your shop yourself.</p>

    <h2>2. Who can sign up</h2>
    <p>You must be at least 18 years old and give your real identity (name, CIN, phone, email). A copy of your CIN is stored encrypted to verify your identity and is deleted after the retention period.</p>

    <h2>3. Your responsibility</h2>
    <p>You are the seller. You are solely responsible for the products you list and sell, their legality, their description, their price, their delivery, after-sales service and your obligations as a merchant (including tax and consumer law). {{ config('morched.brand.name') }} is not a party to your sales.</p>

    <h2>4. Forbidden content</h2>
    <p>Counterfeit or "replica" brand products, illegal goods, weapons, drugs, stolen goods, adult content, and anything that infringes the rights of others are forbidden.</p>

    <h2>5. Suspension</h2>
    <p>If a shop appears to break these terms, it can be suspended automatically while it is reviewed. You will be informed by email and can reply to contest it.</p>

    <h2>6. License and payment</h2>
    <p>Building your shop is free. To make it visible to customers you buy a license for the number of days you choose (1 to 365). The price is proportional: one year = {{ \Morched\Platform\Support\LicensePricing::format(\Morched\Platform\Support\LicensePricing::yearPriceMillimes()) }}. Payment is made through Flouci. When the license ends, the shop is paused (visitors see a payment page, your admin keeps working). If the license is not renewed within {{ config('morched.license.delete_after_days') }} days after the end date, the shop and its data are permanently deleted, after email warnings.</p>

    <h2>7. Your customers' payments</h2>
    <p>Your customers pay you directly (cash on delivery, bank transfer or your own payment account). {{ config('morched.brand.name') }} never receives your sales money.</p>

    <h2>8. Personal data</h2>
    <p>We process your data to provide the service, in line with Tunisian law (Organic Law 2004-63). You can ask for access, correction or deletion at {{ config('morched.brand.support_email') }}. You are responsible for the personal data of your own customers.</p>

    <h2>9. Availability</h2>
    <p>We do our best to keep the service running and make daily backups, but we cannot guarantee uninterrupted service.</p>

    <h2>10. Changes</h2>
    <p>These terms may change. The version you accepted is recorded with the date and your IP address.</p>
</div>
@endsection
