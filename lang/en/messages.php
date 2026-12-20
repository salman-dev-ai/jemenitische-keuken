<?php

declare(strict_types=1);

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * 📄 المسار: lang/en/messages.php
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * 🎯 الغرض:
 *    English translations file — mirrors the structure of lang/ar/messages.php.
 *
 * 🧩 يعتمد على:
 *    - Laravel 12.x Translator
 *    - Mirrors ar/messages.php key structure (no missing keys)
 *
 * ⚠️ تحذيرات مهمة:
 *    - Keep keys in sync with ar/nl versions to avoid missing translations.
 *
 * 🕒 آخر تحديث: 2026-09-24
 * ═══════════════════════════════════════════════════════════════════════════
 */

return [
    // ═══════════════════════════════════════════
    // 🧭 Navigation
    // ═══════════════════════════════════════════
    'nav' => [
        'home' => 'Home',
        'about' => 'Our Story & Heritage',
        'menu' => 'Food Menu',
        'gallery' => 'Gallery',
        'reservation' => 'Book a Table',
        'contact' => 'Contact Us',
        'bookTableBtn' => 'Book Your Table Now',

        // New nav labels
        'offers' => 'Offers',
        'reserve' => 'Reserve',
        'order' => 'Order',
        'contactLink' => 'Contact',

        'primary' => 'Primary navigation',
        'secondary' => 'Secondary navigation',
        'mobile' => 'Mobile menu',
        'toggleMenu' => 'Open or close menu',

        'galleryHeritage' => 'Gallery',
        'restaurantInfo' => 'information',

        // Header service buttons
        'whatsapp' => 'WhatsApp',
        'delivery' => 'Delivery',
    ],

    'cookies' => [
        'aria' => 'Cookie notice',
        'title' => 'Cookies on this website',
        'message' => 'We only use functional cookies that are required for the website to work, such as remembering your cart and your details for a next order. We do not use analytics or tracking cookies.',
        'accept' => 'Agree',
        'necessary' => 'Necessary only',
    ],

    // ═══════════════════════════════════════════
    // 🏷️ Brand
    // ═══════════════════════════════════════════
    'brand' => [
        'name' => 'Yemeni Kitchen',
        'subName' => 'JEMENITISCHE KEUKEN',
        'slogan' => 'The Origin of Mandi',
        'description' => 'We take you on an authentic culinary journey...',
    ],

    // ═══════════════════════════════════════════
    // 🏠 Home Page
    // ═══════════════════════════════════════════
    'home' => [
        'greetingBadge' => 'Welcome to the House of Yemeni Generosity and Authenticity',
        'heroTitle' => 'The Royal Taste of Yemeni Mandi',
        'heroSubtitle' => 'Slow-cooked over Samr wood fire and prepared with secret Yemeni spices...',
        'ctaReserve' => 'Book Your Table',
        'ctaMenu' => 'Explore Our Royal Menu',
        'hospitalityNote' => 'Complimentary hospitality service and Adeni tea for all guests',

        'stats' => [
            'years' => ['value' => '+25',  'label' => 'Years of Mandi Experience'],
            'halal' => ['value' => '100%', 'label' => 'Fresh Local Halal Meat Every Day'],
            'spices' => ['value' => '+18',  'label' => 'Rare and Authentic Yemeni Spices'],
            'rating' => ['value' => '4.9★', 'label' => 'Guest Satisfaction Rating'],
        ],

        'majlis' => [
            'badge' => 'Hospitality & Family Privacy',
            'title' => 'An Atmosphere Blending the Yemeni Majlis with European Elegance',
            'desc' => 'Choose the seating experience that suits you best...',
            'features' => [
                'Private traditional floor-seating Majlis areas for families with complete privacy.',
                'Spacious royal tables prepared for special occasions and elegant gatherings.',
                'Complimentary Yemeni frankincense and oud fragrance after every meal.',
            ],
            'cta' => 'Book Your Preferred Seating in Advance',
            'quote' => 'In Yemen, hospitality is not merely about food; it is a tradition of generosity and love passed down from one generation to the next.',
        ],
    ],

    // ═══════════════════════════════════════════
    // 🍽️ Menu
    // ═══════════════════════════════════════════
    'menu' => [
        'badge' => 'Royal Dishes',
        'title' => 'Traditional Yemeni Cuisine Categories',
        'subtitle' => 'A rich menu carefully categorized according to the highest standards of quality and authentic Yemeni flavor',
        'dishes' => 'Dishes',
        'all' => 'All Dishes',
        'selected' => 'Selected',
        'browse' => 'Explore Dishes',
        'orderNow' => 'Book to Taste It',
        'empty' => 'There are currently no available dishes in this category.',
        'chefSpecial' => "Chef's Royal Special",
        'addToCart' => 'Add to Cart',
        'cartReady' => 'Your royal cart is ready',
        'total' => 'Total',
        'checkout' => 'Complete Order',
        'cart' => 'Your Cart & Reservation',
        'items' => 'selected items',
        'emptyText' => "You haven't added any dishes to your feast yet.",
        'browseMenu' => 'Browse Menu Now',
        'selectedDishes' => 'Selected Dishes for the Feast',
        'featured' => 'Featured',
        'spicy' => 'Spicy',
        'details' => 'Details',
        'removeFromCart' => 'Remove dish from cart',
        'popular_title' => 'Popular Dishes',

        'free_drink_badge' => 'Includes a free drink',
        'free_drink_hint' => 'Choose your free drink in the cart.',
        'free_drink_none' => 'No free drink available right now.',
        'free_drink_added_hint' => 'This dish includes a free drink — pick it in the cart.',

    ],

    // ═══════════════════════════════════════════
    // 📅 Reservation
    // ═══════════════════════════════════════════
    'reservation' => [
        'badge' => 'Instant Online Reservation',
        'title' => 'Book Your Table',
        'subtitle' => 'Choose the number of guests, preferred time, and seating location, and we will prepare the perfect table for you.',
        'tablesAvailable' => 'Table available at this time',
        'welcome' => 'Welcome, :name. Your reservation has been successfully confirmed.',
        'referenceCode' => 'Reservation Reference Code',
        'date' => 'Date',
        'time' => 'Time',
        'guests' => 'Number of Guests',
        'guestsCount' => ':count guests',
        'tableNumber' => 'Table Number',
        'table' => 'Table',
        'errorTitle' => 'Please Check Your Information',
        'step1' => 'Guest & Time Details',
        'partySize' => 'Number of Guests',
        'guestsLabel' => 'Guests',
        'reservationDate' => 'Reservation Date',
        'today' => 'Today',
        'tomorrow' => 'Tomorrow',
        'preferredTime' => 'Preferred Arrival Time',
        'email' => 'Email Address',
        'sessionDuration' => 'Available seating duration: 90 minutes',
        'step2' => 'Choose Your Table & Seating Location',
        'capacity' => 'Capacity: :count guests',
        'available' => 'Available',
        'selected' => 'Selected ✓',
        'mainHall' => 'Main Hall',
        'instantConfirm' => 'Instant Confirmation',
        'noTables' => 'There are no available tables for :count guests at this time. Please try another time or date.',
        'step3' => 'Contact Details & Special Requests',
        'fullName' => 'Full Name',
        'fullNamePlaceholder' => 'Enter your name',
        'phone' => 'Phone Number for Confirmation',
        'specialRequests' => 'Special Notes or Requests (Optional)',
        'specialRequestsPlaceholder' => 'Do you have a special occasion? Need high chairs or specific arrangements?',
        'submit' => 'Submit and Confirm Reservation',
        'processing' => 'Processing your reservation and checking availability...',
        'contactDetails' => 'Reservation & Contact Details',

        // Service Type
        'serviceType' => 'Service Type',
        'dineIn' => 'Dine In 🍽️',
        'takeaway' => 'Takeaway 🥡',
        'delivery' => 'Home Delivery 🚚',

        'orderTotal' => 'Total Order Amount:',
        'confirmReservation' => 'Confirm Order',
        'processingReservation' => 'Processing your order...',
        'smsNotice' => 'A copy of your order will be sent to your WhatsApp for confirmation',
        'requestsPlaceholderMenu' => 'Example: Please prepare Adeni tea, or there is a nut allergy...',

        // General messages
        'success' => 'Your reservation request has been successfully submitted! We will confirm it shortly.',
        'generic_error' => 'An unexpected error occurred. Please try again later.',
        'rate_limit_exceeded' => 'Too many attempts. Please try again in a moment.',
    ],

    // ═══════════════════════════════════════════
    // 🛒 Order
    // ═══════════════════════════════════════════
    'order' => [
        // General
        'generic_error' => 'We could not complete your order. Please try again.',
        'rate_limit_exceeded' => 'Too many order attempts. Please try again in %d seconds.',

        // Delivery fields (required only for DELIVERY)
        'address_required' => 'Delivery address is required.',
        'city_required' => 'City is required.',
        'postal_required' => 'Postal code is required.',

        // Phone format
        'phone_format' => 'Invalid phone number (Arabic and English digits are allowed).',

        // Error titles & validation
        'error_title' => 'Order could not be completed',
        'validation_error' => 'Please check the fields',
        'validation_summary' => ':count error(s) preventing checkout — please review the highlighted fields.',
    ],

    // ═══════════════════════════════════════════
    //   Remember Me + Address Fields
    // ═══════════════════════════════════════════
    'remember' => [
        'welcome_back' => 'Welcome back! 👋',
        'filled_automatically' => 'Your details have been filled automatically.',
        'not_you' => 'Not you?',
        'checkbox' => 'Remember me next time  ',
        'confirm_forget' => 'Are you sure? Your saved details will be cleared.',
        'confirm_title' => 'Confirm clearing details',
        'confirm_yes' => 'Yes, clear my details',

        'forgotten_title' => 'Your details have been cleared',
        'forgotten_message' => 'You can start fresh.',

        'delivery_details' => 'Delivery Address Details  ',
        'address' => 'Full Address',
        'address_placeholder' => 'e.g. Kerkstraat 123, II',
        'city' => 'City',
        'city_placeholder' => 'Amsterdam',
        'postal_code' => 'Postal Code',
        'postal_placeholder' => '1012 NK',
    ],

    // ═══════════════════════════════════════════
    // ✅ Global confirmation dialog (wire:confirm replacement)
    // ═══════════════════════════════════════════
    'confirm' => [
        'yes' => 'Confirm',
        'cancel' => 'Cancel',
    ],

    // ═══════════════════════════════════════════
    // 🔔 Notifications (Toast) — single source
    // ═══════════════════════════════════════════
    'notifications' => [
        'reservation_title' => '🎉 Reservation Confirmed!',
        'reservation_message' => 'Your reservation has been received.',
        'order_title' => '👑 Order Received!',
        'order_message' => 'Our team will contact you shortly.',
        'preorder_title' => '🛒 Pre-order Added!',
        'preorder_message' => 'We will prepare your dishes before you arrive.',
    ],

    // ═══════════════════════════════════════════
    // 📲 Reservation confirmation message (WhatsApp)
    // ═══════════════════════════════════════════
    'reservation_confirmation' => [
        'toast_title' => '✅ Reservation confirmed',
        'toast_body' => 'Send the confirmation to :name on WhatsApp.',
        'send_action' => 'Send confirmation on WhatsApp',
        'whatsapp_title' => '*Your reservation at :restaurant is confirmed*',
        'whatsapp_greeting' => 'Hello :name,',
        'whatsapp_intro' => 'We are happy to confirm your reservation. Here are the details:',
        'whatsapp_reference' => 'Reference: :code',
        'whatsapp_datetime' => 'When: :date at :time',
        'whatsapp_guests' => 'Guests: :count',
        'whatsapp_requests' => 'Special requests: :requests',
        'whatsapp_footer' => 'We look forward to welcoming you. Reply to this message for changes.',
    ],

    // ═══════════════════════════════════════════
    // 📲 Order status update to customer (WhatsApp)
    // ═══════════════════════════════════════════
    'order_status' => [
        'toast_title' => '📦 Order status updated',
        'toast_body' => 'Send the update for order :number to the customer on WhatsApp.',
        'send_action' => 'Send order update on WhatsApp',
        'whatsapp_title' => '*Update about your order at :restaurant*',
        'whatsapp_greeting' => 'Hello :name,',
        'whatsapp_intro_completed' => 'Your order has been completed successfully. Thank you for choosing us!',
        'whatsapp_intro_cancelled' => 'We are sorry to inform you that your order has been cancelled. Reply to this message for any questions.',
        'whatsapp_order_number' => 'Order number: :number',
        'whatsapp_status' => 'Status: :status',
        'whatsapp_items_header' => 'Items:',
        'whatsapp_total' => 'Total: :total',
        'whatsapp_footer' => 'We look forward to serving you again.',
    ],

    'order_prep' => [
        'toast_prep_title' => '⏱️ Order preparation time set',
        'toast_prep_body' => 'Send the estimated preparation time for order :number to the customer on WhatsApp.',
        'toast_ready_title' => '✅ Order marked as ready',
        'toast_ready_body' => 'Send the readiness notice for order :number to the customer on WhatsApp.',
        'whatsapp_ready_in' => 'Your order is expected to be ready in approximately :minutes minutes.',
        'whatsapp_ready_now' => 'Your order is now ready.',
        'whatsapp_footer' => 'Thank you for your order!',
    ],

    // ═══════════════════════════════════════════
    // 🖼️ Gallery
    // ═══════════════════════════════════════════
    'gallery' => [
        'badge' => 'Traditional Heritage Gallery',
        'title' => 'Authentic Moments Filled with the Aroma of Wood Fire and Spices',
        'subtitle' => 'Discover our hospitality, traditional Mandi and Muthbi cooking, and authentic Yemeni seating experiences',
        'categories' => 'Gallery Categories',
        'loading' => 'Loading images...',
        'empty' => 'No images available in this category yet.',

    ],

    // ═══════════════════════════════════════════
    // 👣 Footer
    // ═══════════════════════════════════════════
    'footer' => [
        'quickLinks' => 'Quick Links',
        'rights' => 'All rights reserved to Yemeni Kitchen',
        'contact' => 'Contact Us',
        'welcome' => 'We welcome you daily',
        'hours' => 'Opening Hours',
        'hoursUnavailable' => 'Please contact us for opening hours.',
        'reserveNow' => 'Book Your Table Now',
        'whatsapp' => 'Contact via WhatsApp',
        'viewMap' => 'View Location on Map',
    ],

    // ═══════════════════════════════════════════
    // ⭐ Reviews
    // ═══════════════════════════════════════════
    'reviews' => [
        'badge' => 'Guest Reviews',
        'title' => 'What Lovers of Yemeni Taste in Europe Say',
        'stats' => 'Excellent 4.9 out of 5 rating based on over 1,450 verified reviews',
        'verified' => 'Verified Guest',
        'favorite' => 'Favorite Dish',
    ],

    // ═══════════════════════════════════════════
    // ⚠️ Error Messages (Services/Exceptions)
    // ═══════════════════════════════════════════
    'errors' => [
        // ReservationService
        'missing_customer_data' => 'Please enter name and phone number.',
        'missing_required_fields' => 'Required fields are missing (date and time).',
        'invalid_party_size' => 'Invalid party size (1-20).',
        'invalid_status' => 'Invalid reservation status.',
        'invalid_date_format' => 'Invalid date format.',
        'invalid_time_format' => 'Invalid time format.',
        'past_date' => 'Cannot book a past date.',
        'time_conflict' => 'Sorry, this time is fully booked. Please choose another time.',

        // OrderService
        'empty_cart' => 'Cannot create an order without items.',
        'menu_item_unavailable' => 'The requested item (#:id) is not available.',
        'invalid_quantity' => 'Invalid quantity for ":name" (value: :qty).',
        'invalid_menu_item_id' => 'Invalid menu item ID.',
        'invalid_reservation' => 'The linked reservation does not exist.',
        'invalid_order_status' => 'Invalid order status.',
        'invalid_order_type' => 'Invalid order type.',

        'free_drink_not_eligible' => 'The item ":name" does not include a free drink.',
        'invalid_free_drink' => 'The selected drink is not allowed for this item.',
        'free_drink_quantity_exceeded' => 'You exceeded the allowed free drinks for ":name" (max: :max).',
    ],
    // ═══════════════════════════════════════════
    // 📞 Contact section
    // ═══════════════════════════════════════════
    'contact' => [
        'badge' => 'Contact Us',
        'title' => 'We look forward to your visit and your questions',
        'subtitle' => 'Our team is ready to answer all your questions, and we welcome you to our restaurant in Amsterdam.',

        // Map and contact cards
        'directions' => 'Directions',
        'call_us' => 'Call Us',
        'phone_label' => 'Phone number',
        'phone_hint' => 'Available during opening hours',
        'write_us' => 'Write to Us',
        'email_label' => 'Email',
        'email_hint' => 'We will reply as soon as possible',

        'whatsapp_us' => 'Chat on WhatsApp',
        'whatsapp_open' => 'Open chat',
        'whatsapp_hint' => 'Quick reply within minutes',
        'whatsapp_unavailable' => 'WhatsApp is currently unavailable',

        'form' => [
            'title' => 'Send Us a Message',
            'subtitle' => 'Your feedback matters. Write to us and we will get back to you as soon as possible.',
            'success' => 'Your message has been sent successfully. We will contact you as soon as possible.',

            // Note: the asterisk (*) is added in the template
            'name' => 'Full name',
            'email' => 'Email',
            'phone' => 'Phone / WhatsApp number',
            'whatsapp' => 'Phone / WhatsApp number',
            'subject' => 'Type of inquiry',
            'message' => 'Your message or special request',

            'name_placeholder' => 'Enter your full name',
            'email_placeholder' => 'Enter your email address',
            'whatsapp_placeholder' => 'Enter your phone or WhatsApp number',
            'message_placeholder' => 'Write your message here...',

            'submit' => 'Send message now →',
            'submit_whatsapp' => 'Send Message',
            'whatsapp_unavailable' => 'WhatsApp service is currently unavailable',
            'whatsapp_note' => 'WhatsApp will open on your device — tap Send inside the app to complete sending.',

            'subjects' => [
                'inquiry' => 'General inquiry about the restaurant and menu',
                'event' => 'Private event or large family gathering booking',
                'catering' => 'Catering and external banquet services',
            ],
        ],

        'details' => [
            'address' => 'Address & Location',
            'addressValue' => 'Damrak 45, Amsterdam, Netherlands',
            'hours' => 'Opening Hours',
            'hoursValue' => 'Daily from 12:00 to 23:30',
        ],
    ],

    // ═══════════════════════════════════════════
    // 🔢 Enums
    // ═══════════════════════════════════════════
    'enums' => [
        'order_status' => [
            'pending' => 'Pending',
            'processing' => 'Processing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ],
        'order_type' => [
            'pickup' => 'Pickup (Takeaway)',
            'dine_in' => 'Dine-in',
            'preorder' => 'Pre-order with Reservation',
            'delivery' => 'Delivery',
        ],
        'reservation_status' => [
            'pending' => 'Pending Confirmation',
            'confirmed' => 'Confirmed',
            'seated' => 'Guests Seated',
            'cancelled' => 'Cancelled',
            'no_show' => 'No Show',
        ],
    ],

    // ═══════════════════════════════════════════
    // ♿ Accessibility & UI
    // ═══════════════════════════════════════════
    'accessibility' => [
        'loading' => 'Loading...',
        'scrollToTop' => 'Scroll to top',
    ],

    'discount_type' => [
        'percentage' => 'Percentage',
        'fixed' => 'Fixed Amount',
    ],
    'media_type' => [
        'image' => 'Image',
        'video' => 'Video',
    ],
];
