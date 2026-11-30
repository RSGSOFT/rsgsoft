<?php

return [
    'validation' => [
        'required' => 'Please fill in “:attribute”.',
        'string' => '“:attribute” must be text.',
        'min' => '“:attribute” must be at least :min characters long.',
        'max' => '“:attribute” must be no longer than :max characters.',
        'email' => 'Enter a valid email address, for example name@example.com.',
        'phone_format' => 'A phone number can contain only digits, spaces and the characters + ( ) - .',
        'phone_digits' => 'A phone number must have :min to :max digits.',
        'type' => 'The request type is not valid. Reload the page and try again.',
        'interest' => 'Choose a topic from the list.',
        'stores_count' => 'Choose the number of stores from the list.',
        'product_unavailable' => 'This product is not available right now. Reload the page and try again.',
        'edition_unavailable' => 'This plan is not available right now. Reload the page and try again.',
        'edition_mismatch' => 'This plan does not belong to the selected product. Reload the page and try again.',
        'vendor_unavailable' => 'This partner is not available right now. Reload the page and try again.',
        'consent' => 'To send the request, agree to the processing of your personal data.',
    ],
    'attributes' => [
        'type' => 'Request type',
        'interest' => 'Topic',
        'name' => 'Your name',
        'phone' => 'Phone',
        'company' => 'Company',
        'email' => 'Email',
        'stores_count' => 'Number of stores',
        'message' => 'Message',
        'product_id' => 'Product',
        'edition_id' => 'Plan',
        'vendor_id' => 'Partner',
        'consent' => 'Consent',
    ],
    'limit' => [
        'message' => 'Too many requests have been sent from this address in the last hour. Please try again later.',
    ],
];
