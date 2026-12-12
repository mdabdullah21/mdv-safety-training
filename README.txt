=== I&G Training Academy / MDV Safety Training Pro (WordPress + Elementor Theme) ===
Version: 1.4.0

CHANGELOG:
1.4.0
- Real Stripe checkout: Payment Element (card + Google Pay) is mounted and payment confirmed before a receipt is issued.
- Booking details are read from the Stripe PaymentIntent; one payment can only ever create one booking (unique intent key).
- Stripe webhook (payment_intent.succeeded) creates the booking even if the customer closes the tab.
- Fiscal receipt numbers are generated under a database lock (no duplicates or gaps).
- Session seats are validated and decremented; sold-out sessions are disabled.
- Pre-recorded lessons and quiz are only available to customers who booked, assigned employees, and staff.
- Lesson progress is tracked server-side (a lesson completes after ~80% of its duration); quiz requires login.
- Currency setting (EUR/GBP/USD) applied to prices, receipts, emails and CSV.
- Sandbox checkout (no Stripe key) is restricted to administrators / WP_DEBUG.
- Rate limiting + honeypot on contact, subscribe and checkout endpoints; learner accounts no longer see the manager dashboard.

1.3.0
- Full visual & structural parity with the I&G Training Academy design across all pages (Home, Courses Catalogue, Single Course, For Businesses, About Us, Contact, How It Works, FAQs, Login/Register, and Legal pages).
- 16 custom Elementor widgets under the "I&G Training Academy" category with editable text, media, and repeater controls.
- Updated starter importer with all 8 Health & Safety courses and full Elementor page layouts.
- Replaced emojis with Lucide-style inline SVG icons and added crisp I&G SVG logo.
- Security & stability hardening: MySQL strict-mode table fix, server-side Stripe PaymentIntent verification, B2B manager ownership & capability checks, server-only quiz grading, XSS-safe DOM updates, CSV formula sanitization, and rate-limited endpoints.

INSTALLATION INSTRUCTIONS:
1. Log into WordPress Admin -> Appearance -> Themes -> Add New -> Upload Theme.
2. Upload mdv-safety-training.zip and click Activate.
3. Install & activate the free "Elementor" plugin (Plugins -> Add New -> search "Elementor").
4. Go to Appearance -> Safety Theme Setup and click "Import Elementor Starter Pages & Courses".
   This automatically imports all images into your WordPress Media Library, creates 8 sample Health & Safety courses (Face-to-Face, Live Online, Pre-Recorded), and creates Home, Course Player, Business Portal, About Us, Contact, How It Works, FAQs, Login, and Legal pages pre-built with Elementor widgets.
5. Open Pages -> All Pages -> click "Edit with Elementor" on any page to update headlines, text, buttons, repeaters, or images visually.
6. Go to Safety Platform -> Platform Settings to enter your Stripe Keys, Company VAT Details, WhatsApp Number, and optional Gemini API key.
