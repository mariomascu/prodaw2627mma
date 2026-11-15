{{-- Information required by art. 13 GDPR (EU Regulation 2016/679) and the Spanish LOPDGDD (Organic Law 3/2018) --}}
<h2>Your privacy is important to us</h2>
<p>This page explains which personal data we process, why, for how long, who we share it with and how you can exercise your rights, in accordance with the General Data Protection Regulation (GDPR) and Spanish Organic Law 3/2018 on Personal Data Protection and Digital Rights (LOPDGDD).</p>

<h3>Data controller</h3>
<p>{{ $centroNombre }} · {{ $centroDireccion }} · {!! $enlaceEmail !!} · {!! $enlaceTelefono !!}</p>

<h3>What data we process</h3>
<ul>
    <li><strong>Account data:</strong> name, email, phone, language and password (stored encrypted). If you sign in with Google, we receive your name and verified email.</li>
    <li><strong>Initial questionnaire:</strong> sex, goal (for example, relief from pain or injuries) and how often you would like to come.</li>
    <li><strong>Health data:</strong> injuries or discomfort you mention in the questionnaire or in a booking's comments. These are special category data (art. 9 GDPR) and we only process them with your explicit consent.</li>
    <li><strong>Bookings and payments:</strong> services booked, dates, amounts and payment status. We do not store your card details: payment takes place on Stripe's secure page.</li>
    <li><strong>Contact form:</strong> name, email, phone (optional) and the message. They are emailed to the centre only to reply to you and are not stored on the website.</li>
    <li><strong>Technical data:</strong> a session cookie strictly necessary to keep you logged in and remember your language, and the IP address and browser linked to that session. We do not use advertising or analytics cookies.</li>
</ul>

<h3>Purposes and legal basis</h3>
<ul>
    <li><strong>Managing your account, bookings and payments</strong>, and sending welcome and appointment confirmation emails: performance of a contract (art. 6.1.b GDPR).</li>
    <li><strong>Preparing your sessions taking your health into account:</strong> your explicit consent (art. 9.2.a GDPR), given when you register by ticking the corresponding box.</li>
    <li><strong>Complying with tax and accounting obligations</strong> (invoicing): legal obligation (art. 6.1.c GDPR).</li>
    <li><strong>Marketing communications:</strong> only if you expressly and separately agree; never just because you registered (art. 21 of the Spanish LSSI). You can unsubscribe at any time.</li>
</ul>

<h3>How long we keep it</h3>
<p>For as long as your account is active. If you delete it, we erase the account and remove your name, phone, questionnaire answers and appointment comments; we only keep, without any data that identifies you, the service, date and amount for our statistics. Payment records are kept for as long as tax and commercial law requires (up to 6 years).</p>

<h3>Who we share it with</h3>
<p>We do not sell or transfer your data. Only the providers we need to deliver the service can access it, as data processors bound by contract to protect it:</p>
<ul>
    <li><strong>Neon</strong> (database) and <strong>Vercel</strong> (website hosting), with servers in London (United Kingdom, a country with a European Commission adequacy decision).</li>
    <li><strong>Stripe</strong> (payment processing).</li>
    <li><strong>Brevo</strong> (sending emails).</li>
    <li><strong>Google</strong>, only if you choose to sign in with Google.</li>
</ul>
<p>Some of these providers may process data outside the European Economic Area (United States). In that case they do so under the EU-US Data Privacy Framework or standard contractual clauses approved by the European Commission.</p>

<h3>Your rights</h3>
<p>You can exercise your rights of <strong>access, rectification, erasure, objection, restriction of processing and portability</strong> at any time, and <strong>withdraw your consent</strong> without affecting the lawfulness of prior processing:</p>
<ul>
    <li><strong>On the website itself</strong>, in “My profile”: correct your data, <strong>download all your data</strong> (access and portability) and <strong>delete your account</strong> (erasure). If you have pending appointments, cancel them first so that anything you paid is refunded.</li>
    <li><strong>By writing to us</strong> at {!! $enlaceEmail !!} or on WhatsApp at {!! $enlaceTelefono !!}. We will reply within one month at the latest.</li>
</ul>
<p>If you believe we have not handled your rights properly, you can file a complaint with the <strong>Spanish Data Protection Agency</strong> (<a href="https://www.aepd.es" target="_blank" rel="noopener" style="color:var(--primary)">www.aepd.es</a>).</p>

<h3>Security</h3>
<p>We apply appropriate technical and organisational measures: encrypted connection (HTTPS), encrypted passwords, admin panel access restricted to the administrator, and payments handled entirely by Stripe.</p>
