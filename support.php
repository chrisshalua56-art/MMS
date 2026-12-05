<style>
    .container { max-width: 1000px; margin: 0 auto; padding: 2rem; }
    .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 2rem;
    }
    h1 { font-size: 2rem; color: var(--primary); margin-bottom: 0.5rem; }
    .subtitle { color: var(--text-secondary); }
    
    .grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    .card {
        background: var(--bg-secondary);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.5rem;
    }
    .card h3 {
        color: var(--primary);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .contact-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
        padding: 0.75rem;
        background: var(--bg-primary);
        border: 1px solid var(--border);
        border-radius: 8px;
    }
    .faq-item {
        margin-bottom: 1.5rem;
    }
    .faq-q {
        font-weight: 600;
        color: var(--primary);
        margin-bottom: 0.5rem;
    }
    .faq-a {
        color: var(--text-secondary);
        line-height: 1.6;
    }
</style>

<div class="container">
    <div class="header">
        <div>
            <h1>❓ Help & Support</h1>
            <p class="subtitle">We're here to help you</p>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <h3>📞 Contact Us</h3>
            <div class="contact-item">
                <span style="font-size: 1.25rem;">📱</span>
                <div>
                    <div style="font-weight:600;">Phone</div>
                    <div style="color:var(--primary);">+255 XXX XXX XXX</div>
                </div>
            </div>
            <div class="contact-item">
                <span style="font-size: 1.25rem;">📧</span>
                <div>
                    <div style="font-weight:600;">Email</div>
                    <div style="color:var(--primary);">support@mms.co.tz</div>
                </div>
            </div>
            <div class="contact-item">
                <span style="font-size: 1.25rem;">💬</span>
                <div>
                    <div style="font-weight:600;">WhatsApp</div>
                    <div style="color:var(--primary);">+255 XXX XXX XXX</div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>🕐 Working Hours</h3>
            <div class="contact-item">
                <span style="font-size: 1.25rem;">📅</span>
                <div>
                    <div style="font-weight:600;">Monday - Friday</div>
                    <div style="color:var(--text-secondary);">8:00 AM - 5:00 PM</div>
                </div>
            </div>
            <div class="contact-item">
                <span style="font-size: 1.25rem;">📅</span>
                <div>
                    <div style="font-weight:600;">Saturday</div>
                    <div style="color:var(--text-secondary);">9:00 AM - 1:00 PM</div>
                </div>
            </div>
            <div class="contact-item">
                <span style="font-size: 1.25rem;">📅</span>
                <div>
                    <div style="font-weight:600;">Sunday</div>
                    <div style="color:var(--text-secondary);">Closed</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>💡 Frequently Asked Questions</h3>
        
        <div class="faq-item">
            <div class="faq-q">How do I apply for a loan?</div>
            <div class="faq-a">Click on "Apply for Loan" in the sidebar menu, fill out the application form with your details, and submit. Our team will review your application within 2-3 business days.</div>
        </div>

        <div class="faq-item">
            <div class="faq-q">How can I check my loan status?</div>
            <div class="faq-a">Go to "My Loans" from the sidebar to see all your loans and their current status. You can also click on individual loans to view detailed information.</div>
        </div>

        <div class="faq-item">
            <div class="faq-q">How do I make a payment?</div>
            <div class="faq-a">Visit any of our branches or use mobile money (M-Pesa, Tigo Pesa, Airtel Money) to make payments. Your payment history will be updated automatically in your account.</div>
        </div>

        <div class="faq-item">
            <div class="faq-q">What documents do I need for a loan application?</div>
            <div class="faq-a">You'll need a valid ID (National ID or Passport), proof of income, and for business loans, business registration documents. Additional documents may be required based on loan type.</div>
        </div>

        <div class="faq-item">
            <div class="faq-q">How do I update my profile information?</div>
            <div class="faq-a">Click on "My Profile" in the sidebar menu. You can update your contact information, address, and other personal details. Your ID number cannot be changed.</div>
        </div>
    </div>
</div>
