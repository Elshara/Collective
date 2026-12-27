<?php
return ['title' => 'Offer', 'plural' => 'Offers', 'section' => 'Marketplace', 'also' => ['product', 'item', 'listing', 'ad', 'goods'], 'about' => 'Something for sale, to rent or to give away', 'icon' => 'shopping-bag', 'address' => 'market', 'ratings' => true, 'order' => 15, 'on' => false, 'schema' => 'Product', 'sells' => true,
    'fields' => [
        'title' => ['title' => 'Name', 'ask' => 'What is it called?', 'required' => true],
        'pictures' => ['type' => 'pictures', 'title' => 'Pictures', 'show' => 'head', 'order' => 2, 'main' => true],
        'deal' => ['type' => 'choice', 'title' => 'What is it?', 'options' => ['sell' => 'For sale', 'rent' => 'To rent', 'give' => 'To give away', 'swap' => 'To swap', 'seek' => 'Wanted'], 'default' => 'sell', 'filter' => true, 'show' => 'facts', 'order' => 3, 'brief' => true],
        'price' => ['type' => 'money', 'title' => 'Price', 'filter' => true, 'sort' => true, 'show' => 'facts', 'when' => [['deal', 'in', ['sell', 'rent', 'seek']]], 'order' => 4, 'brief' => true],
        'form' => ['type' => 'choice', 'title' => 'How does it get to the buyer?', 'options' => ['ship' => 'By mail', 'collect' => 'To collect', 'file' => 'As a download', 'service' => 'It is a service'], 'default' => 'ship', 'show' => 'facts', 'order' => 5],
        'goods' => ['type' => 'files', 'title' => 'Files that buyers get', 'when' => [['form', 'is', 'file']], 'who' => ['author', 'buyer', 'moderator'], 'show' => 'body', 'order' => 6],
        'state_of' => ['type' => 'choice', 'title' => 'Condition', 'options' => ['new' => 'New', 'used' => 'Used', 'broken' => 'For spare parts'], 'filter' => true, 'show' => 'facts', 'when' => [['form', 'in', ['ship', 'collect']]], 'order' => 7],
        'stock' => ['type' => 'number', 'title' => 'How many are there?', 'least' => 0, 'show' => 'facts', 'order' => 8],
        'section' => ['type' => 'choice', 'title' => 'Section', 'options' => [], 'grows' => true, 'filter' => true, 'order' => 9],
        'text' => ['title' => 'Description', 'ask' => 'What do you want to say about it?'],
        'spot' => ['type' => 'spot', 'title' => 'Location', 'ask' => 'Where is it?', 'order' => 60, 'brief' => true],
    ]];
