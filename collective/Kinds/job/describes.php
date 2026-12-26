<?php
namespace Collective;

/**
 * Describes a job the way search engines list it.
 *
 *     $facts = Thing::described(make('job', ['title' => 'Gardener', 'company' => 'Green', 'hours' => 'part', 'remote' => true]));
 *     [$facts['title'], $facts['hiringOrganization']['name'], $facts['employmentType'], $facts['jobLocationType']]  →  ['Gardener', 'Green', 'PART_TIME', 'TELECOMMUTE']
 */
return function (Thing $job, \Closure $full): array {
    $unit = ['hour' => 'HOUR', 'month' => 'MONTH', 'year' => 'YEAR'][$job->per] ?? null;
    return ['headline' => null, 'author' => null, 'title' => $job->title, 'description' => $job->text, 'hiringOrganization' => ['@type' => 'Organization', 'name' => (string) $job->company],
        'employmentType' => ['full' => 'FULL_TIME', 'part' => 'PART_TIME', 'freelance' => 'CONTRACTOR', 'temporary' => 'TEMPORARY', 'intern' => 'INTERN', 'volunteer' => 'VOLUNTEER'][$job->hours] ?? null, 'datePosted' => Time::iso($job->published), 'validThrough' => $job->ends ? Time::iso((int) $job->ends) : null,
        'jobLocationType' => $job->remote ? 'TELECOMMUTE' : null, 'jobLocation' => is_array($job->spot) && ! empty($job->spot['address']) ? ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $job->spot['address']]] : null, 'directApply' => $job->apply ? false : true,
        'baseSalary' => is_array($job->pay) && $unit ? ['@type' => 'MonetaryAmount', 'currency' => $job->pay['currency'], 'value' => ['@type' => 'QuantitativeValue', 'value' => $job->pay['amount'], 'unitText' => $unit]] : null];
};
