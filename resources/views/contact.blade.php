@extends('layouts.site')

@section('title', 'Contact Us - DigiGo')

@section('content')
<div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-10">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 mb-8">
        <a href="{{ url('/') }}" class="hover:text-blue-600 transition">Home</a>
        <span>/</span>
        <span class="text-slate-900 font-semibold">Contact Us</span>
    </nav>

    <!-- Header Section -->
    <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 mb-3">
            <i class="fa-solid fa-headset text-[11px]"></i> We Are Here to Help
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mb-3">
            Get in Touch With DigiGo
        </h1>
        <p class="text-sm sm:text-base text-slate-600 leading-relaxed">
            Have questions regarding software licenses, subscriptions, physical delivery, or custom orders? Reach out to our dedicated support team anytime.
        </p>
    </div>

    <!-- Contact Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
        
        <!-- WhatsApp Support Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col items-center text-center hover:border-emerald-500 hover:shadow-md transition group">
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                <i class="fa-brands fa-whatsapp"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">WhatsApp Chat</h3>
            <p class="text-xs text-slate-500 mb-4">Fastest response for instant orders & licensing</p>
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', setting('topbar_whatsapp_phone', '8801600793325')) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-emerald-600 hover:text-emerald-700 text-sm flex items-center gap-1.5">
                <span>{{ setting('topbar_whatsapp_phone', '+8801600793325') }}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
            </a>
        </div>

        <!-- Phone Hotline Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col items-center text-center hover:border-blue-500 hover:shadow-md transition group">
            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                <i class="fa-solid fa-phone"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">Hotline & Voice Call</h3>
            <p class="text-xs text-slate-500 mb-4">Dedicated 24/7 hotline assistance</p>
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', setting('topbar_support_phone', '+8809611678088')) }}" class="font-bold text-blue-600 hover:text-blue-700 text-sm flex items-center gap-1.5">
                <span>{{ setting('topbar_support_phone', '+8809611678088') }}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
            </a>
        </div>

        <!-- Email & Office Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col items-center text-center hover:border-indigo-500 hover:shadow-md transition group">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition">
                <i class="fa-solid fa-envelope"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-900 mb-1">Email Support</h3>
            <p class="text-xs text-slate-500 mb-4">Invoices, enterprise licenses & queries</p>
            <a href="mailto:{{ setting('mail_from_address', 'support@digigo.com.bd') }}" class="font-bold text-indigo-600 hover:text-indigo-700 text-sm flex items-center gap-1.5">
                <span>{{ setting('mail_from_address', 'support@digigo.com.bd') }}</span>
                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
            </a>
        </div>

    </div>

    <!-- Contact Form Section -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-10 max-w-3xl mx-auto">
        <div class="text-center mb-8">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 mb-2.5">
                <i class="fa-solid fa-paper-plane text-[10px]"></i> Send Us a Message
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Have Any Inquiries? Let's Talk!
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1.5">
                Fill out the form below and our customer support team will reply within a few hours.
            </p>
        </div>

        <!-- AJAX Feedback Alerts -->
        <div id="contactFormSuccess" class="hidden mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-start gap-3">
            <div class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fa-solid fa-check text-xs"></i>
            </div>
            <div>
                <h5 class="font-bold text-emerald-900 text-sm">Message Sent Successfully!</h5>
                <p id="contactFormSuccessMsg" class="text-xs text-emerald-700 mt-0.5">Thank you! Your message has been received and our team will get back to you shortly.</p>
            </div>
        </div>

        <div id="contactFormError" class="hidden mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-3">
            <div class="w-7 h-7 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fa-solid fa-triangle-exclamation text-xs"></i>
            </div>
            <div class="flex-1">
                <h5 class="font-bold text-rose-900 text-sm">Please Check Your Input</h5>
                <ul id="contactFormErrorList" class="text-xs text-rose-700 mt-1 list-disc list-inside space-y-0.5"></ul>
            </div>
        </div>

        <!-- The Contact Form -->
        <form id="contactAjaxForm" action="{{ route('contact.send') }}" method="POST" class="space-y-5" novalidate>
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Name -->
                <div>
                    <label for="contact_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Your Name <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="text"
                               name="name"
                               id="contact_name"
                               required
                               placeholder="e.g. Shakil Ahmed"
                               class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition">
                        <i class="fa-regular fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    </div>
                    <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="name"></span>
                </div>

                <!-- Email -->
                <div>
                    <label for="contact_email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Email Address <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="email"
                               name="email"
                               id="contact_email"
                               required
                               placeholder="e.g. shakil@example.com"
                               class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition">
                        <i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    </div>
                    <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="email"></span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Phone -->
                <div>
                    <label for="contact_phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Phone Number <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="tel"
                               name="phone"
                               id="contact_phone"
                               required
                               placeholder="e.g. 01700000000"
                               class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition">
                        <i class="fa-solid fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    </div>
                    <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="phone"></span>
                </div>

                <!-- Subject -->
                <div>
                    <label for="contact_subject" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Subject <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="text"
                               name="subject"
                               id="contact_subject"
                               required
                               placeholder="e.g. License Activation Query"
                               class="w-full h-12 pl-11 pr-4 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition">
                        <i class="fa-regular fa-bookmark absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    </div>
                    <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="subject"></span>
                </div>
            </div>

            <!-- Message -->
            <div>
                <label for="contact_message" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    Message <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <textarea name="message"
                              id="contact_message"
                              rows="4"
                              required
                              placeholder="Please describe your question, issue, or order requirements in detail..."
                              class="w-full p-4 pl-11 rounded-xl border border-slate-300 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 transition"></textarea>
                    <i class="fa-regular fa-comment-dots absolute left-4 top-4 text-slate-400 text-sm"></i>
                </div>
                <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="message"></span>
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button type="submit"
                        id="contactSubmitBtn"
                        class="w-full sm:w-auto px-8 h-12 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-600/25 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                    <span id="contactSubmitSpinner" class="hidden">
                        <i class="fa-solid fa-circle-notch fa-spin"></i>
                    </span>
                    <span id="contactSubmitIcon">
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                    </span>
                    <span id="contactSubmitText">Send Message</span>
                </button>
            </div>
        </form>
    </div>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('contactAjaxForm');
    if (!form) return;

    const submitBtn = document.getElementById('contactSubmitBtn');
    const submitText = document.getElementById('contactSubmitText');
    const submitIcon = document.getElementById('contactSubmitIcon');
    const submitSpinner = document.getElementById('contactSubmitSpinner');
    const successBox = document.getElementById('contactFormSuccess');
    const successMsg = document.getElementById('contactFormSuccessMsg');
    const errorBox = document.getElementById('contactFormError');
    const errorList = document.getElementById('contactFormErrorList');
    const fieldErrorSpans = form.querySelectorAll('.field-error');

    const clearErrors = () => {
        errorBox.classList.add('hidden');
        errorList.innerHTML = '';
        fieldErrorSpans.forEach(span => {
            span.textContent = '';
            span.classList.add('hidden');
        });
        form.querySelectorAll('.border-rose-500').forEach(input => {
            input.classList.remove('border-rose-500', 'focus:border-rose-600', 'focus:ring-rose-600/15');
            input.classList.add('border-slate-300', 'focus:border-blue-600', 'focus:ring-blue-600/15');
        });
    };

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearErrors();
        successBox.classList.add('hidden');

        // Client side validation check
        const fields = ['name', 'email', 'phone', 'subject', 'message'];
        let clientHasError = false;

        fields.forEach(field => {
            const input = form.querySelector(`[name="${field}"]`);
            if (!input || !input.value.trim()) {
                clientHasError = true;
                input.classList.remove('border-slate-300');
                input.classList.add('border-rose-500');
                const errSpan = form.querySelector(`.field-error[data-field="${field}"]`);
                if (errSpan) {
                    errSpan.textContent = `The ${field} field is required.`;
                    errSpan.classList.remove('hidden');
                }
            }
        });

        if (clientHasError) {
            errorBox.classList.remove('hidden');
            const li = document.createElement('li');
            li.textContent = 'Please fill out all required fields.';
            errorList.appendChild(li);
            return;
        }

        // Set Loading state
        submitBtn.disabled = true;
        submitSpinner.classList.remove('hidden');
        submitIcon.classList.add('hidden');
        submitText.textContent = 'Sending...';

        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async (response) => {
            const data = await response.json();
            if (!response.ok) {
                throw { status: response.status, data: data };
            }
            return data;
        })
        .then((data) => {
            // Success
            form.reset();
            if (data.message) {
                successMsg.textContent = data.message;
            }
            successBox.classList.remove('hidden');
            successBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        })
        .catch((error) => {
            errorBox.classList.remove('hidden');
            if (error.data && error.data.errors) {
                Object.keys(error.data.errors).forEach(key => {
                    const messages = error.data.errors[key];
                    messages.forEach(msg => {
                        const li = document.createElement('li');
                        li.textContent = msg;
                        errorList.appendChild(li);
                    });

                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.classList.remove('border-slate-300');
                        input.classList.add('border-rose-500');
                    }
                    const errSpan = form.querySelector(`.field-error[data-field="${key}"]`);
                    if (errSpan && messages.length > 0) {
                        errSpan.textContent = messages[0];
                        errSpan.classList.remove('hidden');
                    }
                });
            } else {
                const li = document.createElement('li');
                li.textContent = (error.data && error.data.message) ? error.data.message : 'An unexpected error occurred. Please try again.';
                errorList.appendChild(li);
            }
            errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitSpinner.classList.add('hidden');
            submitIcon.classList.remove('hidden');
            submitText.textContent = 'Send Message';
        });
    });
});
</script>
@endpush

</div>
@endsection

