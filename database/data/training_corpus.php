<?php

// Seed corpus for the local model: [text, category, priority, team].
return [
    // billing
    ['I was charged twice for my subscription this month, please refund the duplicate payment', 'billing', 'high', 'finance'],
    ['My invoice shows the wrong amount and the tax is missing', 'billing', 'normal', 'finance'],
    ["Please send me a copy of last month's invoice for accounting", 'billing', 'low', 'finance'],
    ['The refund you promised has not arrived on my credit card yet', 'billing', 'high', 'finance'],
    ['How do I update the credit card on my billing profile', 'billing', 'low', 'finance'],
    ['Payment failed with an error at checkout and my card was declined', 'billing', 'high', 'finance'],
    ['I want to cancel my subscription and stop all future charges', 'billing', 'normal', 'finance'],
    ['Urgent: unauthorized charge on my card, I need this reversed immediately', 'billing', 'urgent', 'finance'],
    ['Can I change from monthly to annual billing and get the discount', 'billing', 'low', 'finance'],
    ['Our company needs a receipt with the VAT number for the payment', 'billing', 'normal', 'finance'],

    // technical
    ['The app crashes every time I open the dashboard, I see an error message', 'technical', 'high', 'support_engineering'],
    ['Our production API is down and returning 500 errors, this is an outage', 'technical', 'urgent', 'support_engineering'],
    ['The export button does nothing and the page freezes', 'technical', 'normal', 'support_engineering'],
    ['Search results are slow and the page takes minutes to load', 'technical', 'normal', 'support_engineering'],
    ['I get a timeout error when uploading files larger than ten megabytes', 'technical', 'high', 'support_engineering'],
    ['There is a small bug in the settings page, the layout looks broken on mobile', 'technical', 'low', 'support_engineering'],
    ['Critical: all our users cannot access the service, the whole system is down immediately', 'technical', 'urgent', 'support_engineering'],
    ['The integration webhook stopped sending events since yesterday', 'technical', 'high', 'support_engineering'],
    ['How do I configure the API key for the sdk, the documentation is unclear', 'technical', 'low', 'support_engineering'],
    ['Data is not syncing between the mobile app and the website, sync error', 'technical', 'high', 'support_engineering'],

    // account
    ['I forgot my password and the reset email never arrives', 'account', 'normal', 'customer_success'],
    ['Please change the email address on my account', 'account', 'low', 'customer_success'],
    ['I cannot log in to my account, it says my credentials are invalid', 'account', 'high', 'customer_success'],
    ['How do I add a new member to our workspace and set their permissions', 'account', 'low', 'customer_success'],
    ['Please delete my account and all my personal data', 'account', 'normal', 'customer_success'],
    ['My account was locked after too many login attempts and I need access urgently for a meeting', 'account', 'urgent', 'customer_success'],
    ['I want to enable two factor authentication on my profile', 'account', 'low', 'customer_success'],
    ['Transfer the ownership of our workspace to my colleague', 'account', 'normal', 'customer_success'],
    ['Someone else logged into my account, I think it was hacked', 'account', 'urgent', 'support_engineering'],
    ['My username shows the wrong name, can you update my profile', 'account', 'low', 'customer_success'],

    // shipping
    ['My order has not arrived yet and the tracking number shows no update', 'shipping', 'high', 'logistics'],
    ['The package was delivered to the wrong address', 'shipping', 'high', 'logistics'],
    ['When will my parcel ship, I ordered it last week', 'shipping', 'normal', 'logistics'],
    ['The item arrived damaged and the box was crushed', 'shipping', 'high', 'logistics'],
    ['Can I change the delivery address before the order ships', 'shipping', 'normal', 'logistics'],
    ['I received the wrong product in my shipment, I need an exchange', 'shipping', 'normal', 'logistics'],
    ['Do you ship internationally and how much is the delivery fee', 'shipping', 'low', 'logistics'],
    ['My courier says delivery failed three times, please reship the package urgently', 'shipping', 'urgent', 'logistics'],
    ['Please send me the tracking link for my order', 'shipping', 'low', 'logistics'],
    ['A package is missing from my delivery, only two of three boxes arrived', 'shipping', 'high', 'logistics'],

    // feature_request
    ['It would be great if you added a dark mode to the app', 'feature_request', 'low', 'product'],
    ['Please add the ability to export reports as pdf', 'feature_request', 'low', 'product'],
    ['We would love an integration with our calendar, suggestion for the roadmap', 'feature_request', 'low', 'product'],
    ['Can you support bulk editing of items, that would save us hours', 'feature_request', 'normal', 'product'],
    ['Feature request: custom roles and finer permissions for members', 'feature_request', 'normal', 'product'],
    ['I suggest adding keyboard shortcuts for common actions', 'feature_request', 'low', 'product'],
    ['Any plans to release a mobile app for android', 'feature_request', 'low', 'product'],
    ['It would help if the dashboard allowed saving custom filters', 'feature_request', 'low', 'product'],
    ['Please consider adding single sign on for our company, it is a blocker for our purchase', 'feature_request', 'high', 'product'],
    ['Our group needs an api endpoint for listing all users, would be a useful addition', 'feature_request', 'normal', 'product'],

    // general
    ['I would like to speak with someone about a partnership', 'general', 'low', 'customer_success'],
    ['Thank you for the quick response yesterday, the support was great', 'general', 'low', 'customer_success'],
    ['What are your support hours and which languages do you speak', 'general', 'low', 'customer_success'],
    ['I have a question about your company and where your office is located', 'general', 'low', 'customer_success'],
    ['Please send me information about your enterprise plan and pricing', 'general', 'normal', 'customer_success'],
    ['Can I get a demo of the product for my colleagues next week', 'general', 'normal', 'customer_success'],
    ['I am a student and want to know if there is an educational program', 'general', 'low', 'customer_success'],
    ['Where can I find your terms of service and privacy policy', 'general', 'low', 'customer_success'],
    ['I would like to give feedback on my experience with your support', 'general', 'low', 'customer_success'],
    ['Urgent request from our legal department, call us back today about the contract', 'general', 'urgent', 'customer_success'],
];
