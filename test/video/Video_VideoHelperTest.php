<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/test/test_header.php';
XG_App::includeFileOnce('/widgets/video/lib/helpers/Video_VideoHelper.php');
XG_App::includeFileOnce('/lib/XG_TagHelper.php');
XG_App::includeFileOnce('/widgets/video/models/Video.php');

class Video_VideoHelperTest extends UnitTestCase {

    public function testIsPlayable() {
        $this->assertTrue(Video_VideoHelper::isPlayable('video/mp4'));
        $this->assertTrue(Video_VideoHelper::isPlayable('video/webm'));
        $this->assertFalse(Video_VideoHelper::isPlayable('application/octet-stream'));
        $this->assertFalse(Video_VideoHelper::isPlayable('image/png'));
        $this->assertFalse(Video_VideoHelper::isPlayable(null));
    }

    public function tearDown() {
        XG_TestHelper::deleteTestObjects();
    }

}

require $_SERVER['DOCUMENT_ROOT'] . '/test/test_footer.php';
