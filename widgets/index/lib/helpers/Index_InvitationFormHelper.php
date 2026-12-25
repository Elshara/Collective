<?php

/**
 * Utility functions for working with the GUI framework for the invitation pages.
 *
 * @see Index_InvitationController
 * @see Index_InvitationHelper
 */
class Index_InvitationFormHelper {

    /**
     * Handles the submission of the Enter Email Addresses form.
     *
     * Expected POST variables:
     *     emailAddresses - email addresses separated by commas, semicolons, and whitespace
     *     message - optional message for the invitation
     *
     * @return array  an array containing:
     *     errorHtml - optional HTML error message
     *     contactList - an array of contacts, each being an array with keys "name" and "emailAddress"
     */
    public static function processEnterEmailAddressesForm() {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        XG_App::includeFileOnce('/lib/XG_ValidationHelper.php');
        $emailAddresses = self::extractEmailAddresses($_POST['emailAddresses']);
        if (! $emailAddresses) { return array('errorHtml' => xg_html('PLEASE_ENTER_EMAIL_ADDRESSES')); }
        $invalidEmailAddresses = array();
        foreach ($emailAddresses as $emailAddress) {
            if (! XG_ValidationHelper::isValidEmailAddress($emailAddress)) {
                $invalidEmailAddresses[] = $emailAddress;
            }
        }
        if ($invalidEmailAddresses) {
            $errorHtml = '<p>' . xg_html('FOLLOWING_DO_NOT_SEEM_VALID') . '</p><ul>';
            foreach (array_slice($invalidEmailAddresses, 0, 5) as $invalidEmailAddress) {
                $errorHtml .= '<li>' . xnhtmlentities($invalidEmailAddress) . '</li>';
            }
            $errorHtml .= '</ul>';
            return array('errorHtml' => $errorHtml);
        }
        if (mb_strlen($_POST['message']) > Index_InvitationHelper::MAX_MESSAGE_LENGTH) { return array('errorHtml' => xg_html('MESSAGE_TOO_LONG', Index_InvitationHelper::MAX_MESSAGE_LENGTH)); }
        return array('contactList' => self::emailAddressesToContactList($emailAddresses));
    }

    /**
     * Handles the submission of the Invite Friends form.
     *
     * Expected POST variables:
     *     friendSet - base set of friends: null, Index_MessageHelper::ALL_FRIENDS, or Index_MessageHelper::FRIENDS_ON_NETWORK
     *     screenNamesIncluded - JSON array of screen names of friends to include with the base set
     *     screenNamesExcluded - JSON array of screen names of friends to exclude from the base set
     *     inviteFriendsMessage - optional message for the invitation
     *
     * @return array  an array containing:
     *     errorHtml - optional HTML error message
     *     friendSet - base set of friends: null, Index_MessageHelper::ALL_FRIENDS, or Index_MessageHelper::FRIENDS_ON_NETWORK
     *     contactList - an array of contacts to include with the base set, each contact being an array with keys "name" and "emailAddress"
     *     screenNamesExcluded - an array of screen names to exclude from the base set
     */
    public static function processInviteFriendsForm() {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
        $json = new NF_JSON(SERVICES_JSON_LOOSE_TYPE);
        $screenNamesIncluded = $json->decode($_POST['screenNamesIncluded']);
        $screenNamesExcluded = $json->decode($_POST['screenNamesExcluded']);
        if (! $screenNamesIncluded && ! $_POST['friendSet']) {
            return array('errorHtml' => xg_html('PLEASE_CHOOSE_FRIENDS'));
        }
        if (mb_strlen($_POST['inviteFriendsMessage']) > Index_InvitationHelper::MAX_MESSAGE_LENGTH) {
            return array('errorHtml' => xg_html('MESSAGE_TOO_LONG', Index_InvitationHelper::MAX_MESSAGE_LENGTH));
        }
        return array('friendSet' => $_POST['friendSet'],
                     'contactList' => self::screenNamesToContactList($screenNamesIncluded),
                     'screenNamesExcluded' => $screenNamesExcluded);
    }

    /**
     * Handles the submission of the Email Application form
     *
     * Expected GET params:
     *     id - content object ID for share; null for invite
     *     groupId - the content ID of the associated Group, or null if none.
     *     eventId - the content ID of the associated Event, or null if none.
     *
     * Expected POST variables:
     *     file - a file containing CSV or VCF data
     *
     * @return array  an array containing:
     *     errorHtml - HTML error message, if an error occurs
     *     target - URL to go to, if no error occurs
     */
    public static function processEmailApplicationForm() {
        XG_App::includeFileOnce('/lib/XG_FileHelper.php');
        if (! $_POST['file']) { return array('errorHtml' => xnhtmlentities(XG_FileHelper::uploadErrorMessage(4))); }
        if ($_POST['file:status']) { return array('errorHtml' => xnhtmlentities(XG_FileHelper::uploadErrorMessage($_POST['file:status']))); }
        $contactList = array();
        foreach (Collective_Contacts::read(XN_Request::uploadedFileContents($_POST['file'])) as $emailAddress => $name) {
            if (strcasecmp(XN_Profile::current()->email, $emailAddress) !== 0) { $contactList[] = array('name' => $name, 'emailAddress' => $emailAddress); }
        }
        $currentRoute = XG_App::getRequestedRoute();
        return array('target' => XG_GroupHelper::buildUrl($currentRoute['widgetName'], $currentRoute['controllerName'], 'editContactList', array(
                'id' => $_GET['id'],
                'groupId' => XG_GroupHelper::currentGroupId(),
                'eventId' => $_GET['eventId'],
                'contactListId' => ContactList::create($contactList)->id)));
    }

    /**
     * Handles the submission of the Contact List form.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *     id - the associated content ID for share messages; null for invitations
     *
     * Expected POST variables:
     *     contactListJson - a JSON array of contacts, each being an array with keys "name" and "emailAddress"
     *     message - optional message for the invitation
     *
     * @param $inviteOrShare string  the current context: "invite" or "share"
     * @param $groupId string  the content ID of the associated Group, or null if none.
     * @param $eventId string  the content ID of the associated Event, or null if none.
     */
    public static function processContactListForm($inviteOrShare, $groupId = null, $eventId = null) {
        try {
            XN_Content::delete(ContactList::load($_GET['contactListId']));
        } catch (Exception $e) {
            // Ignore [Jon Aquino 2007-10-25]
        }
        $json = new NF_JSON(SERVICES_JSON_LOOSE_TYPE);
        self::send(array(
                'inviteOrShare' => $inviteOrShare,
                'groupId' => $groupId,
                'eventId' => $eventId,
                'contactList' => $json->decode($_POST['contactListJson']),
                'message' => $_POST['message'],
                'contentId' => $_GET['id']));
    }

    /**
     * Sends messages to the specified people.
     *
     * @param $args array
     *     inviteOrShare - the current context: "invite" or "share"
     *     groupId - the content ID of the associated Group, or null if none.
     *     eventId - the content ID of the associated Event, or null if none.
     *     friendSet - base set of friends: null, Index_MessageHelper::ALL_FRIENDS, or Index_MessageHelper::FRIENDS_ON_NETWORK
     *     contactList - an array of contacts to include with the base set, each contact being an array with keys "name" and "emailAddress"
     *     screenNamesExcluded - list of screenNames to exclude from the base set
     *     message - optional custom message
     *     contentId - the associated content ID for share messages; null for invitations
     *     retry - whether to retry if errors occur (defaults to true)
     *     shareType - when sharing non-content objects specifies object type to share
     *     docUrl - arbitrary network URL to share
     *     docTitle - URL title
     * @return int - The number of sent invitations
     */
    public static function send($args) {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
        XG_App::includeFileOnce('/lib/XG_ContactHelper.php');
        XG_App::includeFileOnce('/lib/XG_LangHelper.php');
        $count = 0;
        if (! $args['contactList'] && ! $args['friendSet']) { return 0; }
        $json = new NF_JSON(SERVICES_JSON_LOOSE_TYPE);
        $job = XN_Job::create();
        $emailsPerTask = 50;
        $taskContentTemplate = array(
                    'inviteOrShare' => $args['inviteOrShare'],
                    'groupId' => $args['groupId'],
                    'eventId' => $args['eventId'],
                    'docUrl' => $args['docUrl'],
                    'docTitle' => $args['docTitle'],
                    'shareType' => $args['shareType'] ? $args['shareType'] : 'content',
                    'message' => mb_substr($args['message'], 0, 200),
                    'contentId' => $args['contentId'],
                    'retry' => isset($args['retry']) ? $args['retry'] : true);
        if ($args['friendSet']) {
            $count += Index_MessageHelper::numberOfFriendsAcrossNing(XN_Profile::load()->screenName);
            $indexes = XG_LangHelper::indexes(0, $count, $emailsPerTask);
            for ($i = 0; $i < xg_count($indexes) - 1; $i++) {
                $taskContent = $taskContentTemplate;
                $taskContent['friendStart'] = $indexes[$i];
                $taskContent['friendEnd'] = $indexes[$i+1];
                $taskContent['friendSet'] = $args['friendSet'];
                $taskContent['screenNamesExcluded'] = implode(',', (array) $args['screenNamesExcluded']);
                $job->addTask(XN_Task::create(XG_SecurityHelper::addCsrfToken(W_Cache::getWidget('main')->buildUrl('invitation', 'send')), $taskContent));
            }
        }
        if ($args['contactList']) {
            $count += xg_count($args['contactList']);
            foreach (array_chunk((array) $args['contactList'], $emailsPerTask) as $contactBatch) {
                $taskContent = $taskContentTemplate;
                $taskContent['contactList'] = $json->encode($contactBatch);
                $job->addTask(XN_Task::create(XG_SecurityHelper::addCsrfToken(W_Cache::getWidget('main')->buildUrl('invitation', 'send')), $taskContent));
            }
        }
        $result = $job->save();
        if (Index_InvitationHelper::isErrorArray($result)) { throw new Exception(Index_InvitationHelper::errorMessage(key($result))); }
        return $count;
    }

    /**
     * Extracts email addresses from the given string.
     *
     * @param $s string  email addresses delimited by commas, semicolons, and whitespace
     * @return array  the email addresses
     */
    protected static function extractEmailAddresses($s) {
        if (! trim($s)) { return array(); }
        return explode(' ', trim(preg_replace('@([;,]|\s)+@u', ' ', $s)));
    }

    /**
     * Converts the email addresses to contact-list format.
     *
     * @param $emailAddresses array  an array of email addresses
     * @return array  an array of contacts, each an array with keys "name" and "emailAddress"
     */
    public static function emailAddressesToContactList($emailAddresses) {
        $contactList = array();
        foreach ($emailAddresses as $emailAddress) {
            $contactList[] = array('name' => null, 'emailAddress' => $emailAddress);
        }
        return $contactList;
    }

    /**
     * Converts the screen names to contact-list format, using
     * pseudo-email-addresses that the messaging core
     * knows to convert to real email addresses.
     *
     * @param $screenNames array  an array of screen names
     * @return array  an array of contacts, each an array with keys "name" and "emailAddress"
     */
    public static function screenNamesToContactList($screenNames) {
        return self::emailAddressesToContactList(self::screenNamesToPseudoEmailAddresses($screenNames));
    }

    /**
     * Converts the screen names to pseudo-email-addresses that the messaging core
     * knows to convert to real email addresses.
     *
     * @param $screenNames array  an array of screen names
     * @return array  the screen names with "@users" appended
     */
    public static function screenNamesToPseudoEmailAddresses($screenNames) {
        XG_App::includeFileOnce('/lib/XG_Message.php');
        $pseudoEmailAddresses = array();
        foreach ($screenNames as $screenName) {
            $pseudoEmailAddresses[] = XG_Message::pseudoEmailAddress($screenName);
        }
        return $pseudoEmailAddresses;
    }

    /**
     * Creates a name based on the given email address.
     *
     * @param string$emailAddress  the email address to examine
     * @return string  an auto-generated real name
     */
    public static function generateName($emailAddress) {
        if (mb_strpos($emailAddress, '@') === false) { return $emailAddress; }
        return trim(mb_substr($emailAddress, 0, mb_strpos($emailAddress, '@')));
    }

}
