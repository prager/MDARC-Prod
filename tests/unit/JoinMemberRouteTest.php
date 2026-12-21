<?php

use CodeIgniter\Test\CIUnitTestCase;

final class JoinMemberRouteTest extends CIUnitTestCase
{
    public function testPublicJoinMemberRouteAndControllerExist(): void
    {
        $this->assertTrue(method_exists('App\\Controllers\\Home', 'new_member'));
        $routesFile = file_get_contents(APPPATH . '../app/Config/Routes.php');
        $this->assertNotFalse($routesFile);
        $this->assertStringContainsString("'add-mem/new-member'", $routesFile);
    }
}
