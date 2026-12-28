<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 * Update 0
 */
//$routes->get('/', 'Home::index');
$routes->get('/', 'Home::default');
$routes->get('public', 'Home::mainpg');

$routes->post('login', 'Login::index');
$routes->post('switch-mode', 'Login::switchMode', ['filter' => 'csrf']);
$routes->post('register', 'Home::register');
$routes->post('send-reg', 'Home::send_reg');
$routes->get('set-pass/(:segment)', 'Home::set_pass/$1');
$routes->post('set-pass', 'Home::complete_registration');
$routes->post('request-password-reset', 'Home::request_password_reset');
$routes->get('reset-password/(:segment)', 'Home::reset_password/$1');
$routes->post('reset-password', 'Home::complete_password_reset');
$routes->post('master-edit-faq/(:num)', 'Master::edit_faq/$1');
$routes->post('master-edit-faq', 'Master::edit_faq');
$routes->post('master-pin-faq/(:num)', 'Master::pin_faq/$1', ['filter' => 'csrf']);
$routes->post('load-admin/(:num)', 'Master::load_admin/$1');
$routes->post('reset-user/(:num)', 'Master::reset_user/$1');
$routes->post('master-search', 'Master::search');
$routes->post('admin-search', 'Admin::search');
$routes->post('staff-search', 'Staff::search');
$routes->post('admin-edit-mem/(:num)', 'Admin::edit_mem/$1');
$routes->post('admin-edit-mem', 'Admin::edit_mem');
$routes->post('master/add-fam/(:num)', 'Master::add_fam_mem/$1');
$routes->post('master/add-fam-existing/(:num)', 'Master::add_fam_existing/$1');
$routes->post('edit-mem/(:num)', 'Master::edit_mem/$1');
$routes->post('edit-mem', 'Master::edit_mem');
$routes->post('load-silent/(:num)', 'Master::load_silent/$1');
$routes->post('man-payment/(:num)', 'Master::man_payment/$1');
$routes->post('update-mem/(:num)', 'Member::update_mem/$1');
$routes->post('member-search', 'Member::search');
$routes->post('edit-fam-mem/(:num)', 'Member::edit_fam_mem/$1');
$routes->post('add-fam-mem/(:num)', 'Member::add_fam_mem/$1');
$routes->post('do-update', 'Member::do_update');

$routes->post('edit-payment/(:num)', 'Admin::edit_payment/$1');

$routes->get('delete-user/(:num)', 'Master::delete_user/$1');
$routes->get('payment-report', 'Admin::payment_report');
$routes->get('admin-mem-rep', 'Admin::mem_rep');
$routes->get('master-mem-rep', 'Master::mem_rep');
$routes->get('staff-mem-rep', 'Staff::mem_rep');
$routes->post('admin-mem-rep-save', 'Admin::save_mem_rep');
$routes->post('master-mem-rep-save', 'Master::save_mem_rep');
$routes->post('staff-mem-rep-save', 'Staff::save_mem_rep');
$routes->post('proc-payments-report', 'Admin::proc_payments_report');
$routes->get('admin/download_pay_rep', 'Admin::download_pay_rep');
$routes->get('admin/download_transactions', 'Admin::download_transactions');

$routes->get('delete-faq/(:num)', 'Master::delete_faq/$1');
$routes->get('edit-users', 'Master::edit_users');
$routes->get('admin-edit-users', 'Admin::edit_users');
$routes->get('ci-ver', 'Home::index');
$routes->get('logout', 'Login::logout');
$routes->get('master', 'Master::index');
$routes->get('db-backup', 'Master::db_backup');
$routes->get('admin-db-backup', 'Admin::db_backup');
$routes->get('admin', 'Admin::index');
$routes->get('staff', 'Staff::index');
$routes->get('staff-members', 'Staff::show_members');
$routes->get('staff-all-members', 'Staff::show_all_members');
$routes->get('faqs', 'Home::faqs');
$routes->get('master-faqs', 'Master::master_faqs');
$routes->get('admin-faqs', 'Admin::master_faqs');
$routes->get('deactivate/(:num)', 'Master::activate/$1');
$routes->get('activate/(:num)', 'Master::activate/$1');
$routes->get('unauthorize/(:num)', 'Master::authorize/$1');
$routes->get('authorize/(:num)', 'Master::authorize/$1');
$routes->get('add-mem', 'Master::add_mem');
$routes->get('add-mem/new-member', 'Home::new_member');
$routes->post('process-pub-mem', 'Home::process_pub_mem');
$routes->get('join-family', 'Home::join_family');
$routes->post('process-pub-fam', 'Home::process_pub_fam');
$routes->get('join-pay', 'Home::join_pay');
$routes->post('join-payment/confirm', 'Home::confirm_join_payment');
$routes->get('join-complete', 'Home::join_complete');
$routes->post('join-welcome-email', 'Home::send_join_welcome');
$routes->get('admin-add-mem', 'Admin::add_mem');
$routes->get('delete-mem/(:num)', 'Master::delete_mem/$1');
$routes->get('purge-mem/(:num)', 'Master::purge_mem/$1');
$routes->get('un-delete-mem/(:num)', 'Master::un_delete_mem/$1');
$routes->get('set-silent-key/(:num)', 'Master::set_silent/$1');
$routes->get('unset-silent-key/(:num)', 'Master::unset_silent/$1');
$routes->get('master/rem-fam/(:num)', 'Master::remove_fam_mem/$1');
$routes->get('member/rem-fam/(:num)', 'Member::remove_fam_mem/$1');

$routes->get('print-dir', 'Staff::print_dir');
$routes->get('print-callsigns', 'Staff::print_callsigns');

$routes->get('members', 'Master::show_members');
$routes->get('all-members', 'Master::show_all_members');

$routes->get('admin-members', 'Admin::show_members');
$routes->get('admin-all-members', 'Admin::show_all_members');

$routes->get('terms', 'Home::terms');
$routes->get('export-all-mems', 'Admin::export_all_mems');
$routes->get('export-cur-emails', 'Master::export_cur_emails');
$routes->get('export-due-emails', 'Master::export_due_emails');

$routes->get('members/parent/(:num)',   'Master::parent/$1');
$routes->get('members/children/(:num)', 'Master::children/$1');
$routes->get('admin/members/parent/(:num)',   'Admin::parent/$1');
$routes->get('admin/members/children/(:num)', 'Admin::children/$1');
// (optional) also keep query-string versions:
$routes->get('members/children',        'Master::children');
$routes->get('pers-data',        'Member::pers_data');

$routes->get('member/(:any)', 'Member::get_member/$1');
$routes->get('member', 'Member::get_member');
$routes->get('show-update', 'Member::show_update');
$routes->get('mem_print-dir/(:num)', 'Member::print_dir/$1');
