<?php
return ['title' => 'Job', 'plural' => 'Jobs', 'also' => ['position', 'vacancy'], 'icon' => 'briefcase', 'address' => 'jobs', 'order' => 16, 'on' => false, 'display' => 'list', 'schema' => 'JobPosting',
    'fields' => [
        'title' => ['title' => 'Position', 'ask' => 'Which position is open?', 'required' => true],
        'company' => ['type' => 'line', 'title' => 'Employer', 'ask' => 'Who is the employer?', 'required' => true, 'search' => true, 'filter' => true, 'show' => 'facts', 'order' => 2, 'brief' => true],
        'hours' => ['type' => 'choice', 'title' => 'Hours', 'options' => ['full' => 'Full time', 'part' => 'Part time', 'freelance' => 'Freelance', 'temporary' => 'Temporary', 'intern' => 'Internship', 'volunteer' => 'Volunteer'], 'filter' => true, 'show' => 'facts', 'order' => 3],
        'remote' => ['type' => 'yes', 'title' => 'Possible from home', 'filter' => true, 'show' => 'facts', 'order' => 4],
        'pay' => ['type' => 'money', 'title' => 'Pay', 'range' => true, 'filter' => true, 'show' => 'facts', 'order' => 5],
        'per' => ['type' => 'choice', 'title' => 'Per', 'options' => ['hour' => 'Hour', 'month' => 'Month', 'year' => 'Year', 'once' => 'Project'], 'when' => [['pay', 'filled']], 'show' => 'facts', 'order' => 6],
        'text' => ['title' => 'Description', 'ask' => 'What is there to do?', 'required' => true],
        'spot' => ['type' => 'spot', 'title' => 'Location', 'ask' => 'Where is it?', 'order' => 30, 'show' => 'facts', 'brief' => true],
        'apply' => ['type' => 'web', 'title' => 'Address for applications', 'help' => 'If empty, people write you a message', 'show' => 'facts', 'order' => 40],
        'ends' => ['type' => 'moment', 'title' => 'Open until', 'column' => true, 'order' => 50],
    ]];
