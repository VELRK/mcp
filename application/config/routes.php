<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'Home';
$route['shop/product/(:num)'] = 'Shopfront/product/$1';
$route['pay/(:num)/(:any)'] = 'Shopfront/pay/$1/$2';
$route['shopkart-api/shop/pay-product']['POST'] = 'Shopfront/pay_product';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// TalkAIPilot landing (website templates via CodeIgniter)
$route['robots.txt'] = 'seo_public/robots';
$route['sitemap.xml'] = 'seo_public/sitemap';
$route['home'] = 'Home/index';
$route['index'] = 'Home/index';
$route['platform'] = 'Marketing_site/platform';
$route['channels'] = 'Marketing_site/channels';
$route['whatsapp-flows'] = 'Marketing_site/whatsapp_products_redirect';
$route['whatsapp-bulk-messaging'] = 'Marketing_site/whatsapp_products_redirect';
$route['solutions'] = 'Marketing_site/solutions';
$route['whatsapp-chatbot-for-boutiques'] = 'Marketing_site/boutique';
$route['whatsapp-chatbot-for-bakeries'] = 'Marketing_site/bakery';
$route['pricing'] = 'Marketing_site/pricing';
$route['about'] = 'Marketing_site/about';
$route['about-us'] = 'Marketing_site/about';
$route['about-us-05'] = 'Marketing_site/about';
$route['service'] = 'Marketing_site/services';
$route['service/(:any)'] = 'Service/detail/$1';
$route['services'] = 'Marketing_site/services';
$route['services/(:any)'] = 'Service/detail/$1';
$route['case-studies-01'] = 'Service/index';
$route['case-studies-02'] = 'Service/index';
$route['case-studies-03'] = 'Service/index';
$route['case-studies-04'] = 'Service/index';
$route['case-studies-05'] = 'Service/index';
$route['case-studies-01/index.html'] = 'Service/index';
$route['case-studies-04/index.html'] = 'Service/index';
$route['contact'] = 'Marketing_site/contact';
$route['contact/save'] = 'Contact/save';
$route['contact/submit'] = 'Contact/submit';
$route['enquiry'] = 'Enquiry/index';
$route['privacy'] = 'Marketing_site/privacy';
$route['privacy-policy'] = 'Marketing_site/privacy';
$route['terms'] = 'Marketing_site/terms';
$route['terms-and-conditions'] = 'Marketing_site/terms';
$route['terms-conditions'] = 'Marketing_site/terms';
$route['refund'] = 'Marketing_site/refund';
$route['refund-policy'] = 'Marketing_site/refund';
$route['cancellation-refund'] = 'Marketing_site/refund';

// Additional routes
$route['listing'] = 'Listing/index';
$route['listing/search'] = 'Listing/search';
// $route['about'] = 'About/index'; // Commented out - using Home/about instead
$route['blog'] = 'blog/index';
$route['blog/post/(:any)'] = 'blog/show/$1';
$route['blog/create'] = 'Blog/create';
$route['blog/edit/(:num)'] = 'Blog/edit/$1';
$route['blog/delete/(:num)'] = 'Blog/delete/$1';
$route['blog/manage'] = 'Blog/manage';
$route['blog/search'] = 'Blog/search';
$route['blog/(:any)'] = 'blog/show/$1';
$route['blog-detail'] = 'Blog_detail/index';
$route['property-detail'] = 'Property_detail/index';
$route['property-detail/(:any)'] = 'Property_detail/index/$1';
// Support for old HTML file names
$route['property-details-v1'] = 'Property_detail/index';
$route['property-details-v1/(:any)'] = 'Property_detail/index/$1';
$route['property-details-v2'] = 'Property_detail/index';
$route['property-details-v2/(:any)'] = 'Property_detail/index/$1';
$route['property-details-v3'] = 'Property_detail/index';
$route['property-details-v3/(:any)'] = 'Property_detail/index/$1';
$route['property-details-v4'] = 'Property_detail/index';
$route['property-details-v4/(:any)'] = 'Property_detail/index/$1';
$route['login'] = 'Login/index';
$route['register'] = 'Register/index';

// ============================================
// Authentication API Routes
// ============================================
// All routes support both underscore and hyphen formats
// Both /auth/ and /api/auth/ prefixes work the same way

// OTP Management
$route['auth/send_otp'] = 'Auth/send_otp';
$route['auth/send-otp'] = 'Auth/send_otp';
$route['auth/verify_otp'] = 'Auth/verify_otp';
$route['auth/verify-otp'] = 'Auth/verify_otp';
$route['auth/resend_otp'] = 'Auth/resend_otp';
$route['auth/resend-otp'] = 'Auth/resend_otp';

// Profile Management
$route['auth/save_profile'] = 'Auth/save_profile';
$route['auth/save-profile'] = 'Auth/save_profile';
$route['auth/update_profile'] = 'Auth/update_profile';
$route['auth/update-profile'] = 'Auth/update_profile';
$route['auth/profile'] = 'Auth/profile';

// Session Management
$route['auth/check'] = 'Auth/check';
$route['auth/check_auth'] = 'Auth/check';
$route['auth/check-auth'] = 'Auth/check';
$route['auth/refresh_session'] = 'Auth/refresh_session';
$route['auth/refresh-session'] = 'Auth/refresh_session';
$route['auth/logout'] = 'Auth/logout';

// Phone Management
$route['auth/check_phone_exists'] = 'Auth/check_phone_exists';
$route['auth/check-phone-exists'] = 'Auth/check_phone_exists';
$route['auth/check-phone'] = 'Auth/check_phone_exists';
$route['auth/change_phone'] = 'Auth/change_phone';
$route['auth/change-phone'] = 'Auth/change_phone';
$route['auth/verify_phone_change'] = 'Auth/verify_phone_change';
$route['auth/verify-phone-change'] = 'Auth/verify_phone_change';

// Account Management
$route['auth/delete_account'] = 'Auth/delete_account';
$route['auth/delete-account'] = 'Auth/delete_account';

// API routes with /api/ prefix for mobile apps (same endpoints)
$route['api/auth/send_otp'] = 'Auth/send_otp';
$route['api/auth/send-otp'] = 'Auth/send_otp';
$route['api/auth/verify_otp'] = 'Auth/verify_otp';
$route['api/auth/verify-otp'] = 'Auth/verify_otp';
$route['api/auth/resend_otp'] = 'Auth/resend_otp';
$route['api/auth/resend-otp'] = 'Auth/resend_otp';
$route['api/auth/save_profile'] = 'Auth/save_profile';
$route['api/auth/save-profile'] = 'Auth/save_profile';
$route['api/auth/update_profile'] = 'Auth/update_profile';
$route['api/auth/update-profile'] = 'Auth/update_profile';
$route['api/auth/profile'] = 'Auth/profile';
$route['api/auth/check'] = 'Auth/check';
$route['api/auth/check_auth'] = 'Auth/check';
$route['api/auth/check-auth'] = 'Auth/check';
$route['api/auth/refresh_session'] = 'Auth/refresh_session';
$route['api/auth/refresh-session'] = 'Auth/refresh_session';
$route['api/auth/logout'] = 'Auth/logout';
$route['api/auth/check_phone_exists'] = 'Auth/check_phone_exists';
$route['api/auth/check-phone-exists'] = 'Auth/check_phone_exists';
$route['api/auth/check-phone'] = 'Auth/check_phone_exists';
$route['api/auth/change_phone'] = 'Auth/change_phone';
$route['api/auth/change-phone'] = 'Auth/change_phone';
$route['api/auth/verify_phone_change'] = 'Auth/verify_phone_change';
$route['api/auth/verify-phone-change'] = 'Auth/verify_phone_change';
$route['api/auth/delete_account'] = 'Auth/delete_account';
$route['api/auth/delete-account'] = 'Auth/delete_account';
// API routes
$route['api/enquiry_store'] = 'Api/enquiry_store';
$route['api/enquiry/store'] = 'Api/enquiry_store';
$route['api/wishlist/store'] = 'Api/wishlist_store';
$route['api/wishlist/check'] = 'Api/wishlist_check';
$route['api/track_video_play'] = 'Api/track_video_play';
$route['api/video/play'] = 'Api/track_video_play';

// Dashboard routes
$route['dashboard/wishlist'] = 'Dashboard/wishlist';
$route['dashboard/enquiries'] = 'Dashboard/enquiries';


$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

// Additional routes
$route['about'] = 'Marketing_site/about';
$route['properties'] = 'Marketing_site/solutions';
$route['listing'] = 'Marketing_site/solutions';
$route['blog'] = 'blog/index';
$route['blog/detail/(:num)'] = 'blog/show/$1';
$route['blog/(:num)'] = 'blog/show/$1';
$route['contact'] = 'Marketing_site/contact';
$route['contact/submit'] = 'Contact/submit';
// Legacy property route fallback
$route['property/(:any)'] = 'Marketing_site/solutions';
$route['property-detail/(:any)'] = 'Marketing_site/solutions';
$route['privacy-policy'] = 'Marketing_site/privacy';
$route['terms-conditions'] = 'Marketing_site/terms';
$route['refund-policy'] = 'Marketing_site/refund';
$route['testimonials'] = 'Home/testimonials';

// Legacy property admin routes removed — use /admin/* ShopKart panel routes (mirrored at end of file)

// API routes
$route['property/store'] = 'Property/store';
$route['contact/save'] = 'Contact/save';
$route['enquiry/save'] = 'Enquiry/save';
$route['property_search/filter'] = 'Property_search/filter';

// Mobile API routes
$route['api/mobile/home'] = 'Api_mobile/home';
$route['api/mobile/properties'] = 'Api_mobile/properties';
$route['api/mobile/properties/featured'] = 'Api_mobile/featured_properties';
$route['api/mobile/properties/latest'] = 'Api_mobile/latest_properties';
$route['api/mobile/properties/search'] = 'Api_mobile/search_properties';
$route['api/mobile/properties/(:num)'] = 'Api_mobile/property/$1';
$route['api/mobile/blogs'] = 'Api_mobile/blogs';
$route['api/mobile/blogs/(:num)'] = 'Api_mobile/blog/$1';
$route['api/mobile/categories'] = 'Api_mobile/categories';
$route['api/mobile/categories/(:num)'] = 'Api_mobile/category/$1';
$route['api/mobile/cities'] = 'Api_mobile/cities';
$route['api/mobile/cities/(:num)'] = 'Api_mobile/city/$1';
$route['api/mobile/locations'] = 'Api_mobile/locations';
$route['api/mobile/locations/(:num)'] = 'Api_mobile/location/$1';
$route['api/mobile/locations/city/(:num)'] = 'Api_mobile/locations_by_city/$1';
$route['api/mobile/banners'] = 'Api_mobile/banners';
$route['api/mobile/offer_banner'] = 'Api_mobile/offer_banner';
$route['api/mobile/offer_banners'] = 'Api_mobile/offer_banners';
$route['api/mobile/contact'] = 'Api_mobile/contact';
$route['api/mobile/enquiry'] = 'Api_mobile/enquiry';
$route['api/mobile/enquiries/customer/(:num)'] = 'Api_mobile/enquiries_by_customer/$1';
$route['api/mobile/enquiries_by_customer/(:num)'] = 'Api_mobile/enquiries_by_customer/$1';

// Mobile API Authentication Routes
$route['api/mobile/send_otp'] = 'Api_mobile/send_otp';
$route['api/mobile/send-otp'] = 'Api_mobile/send_otp';
$route['api/mobile/verify_otp'] = 'Api_mobile/verify_otp';
$route['api/mobile/verify-otp'] = 'Api_mobile/verify_otp';
$route['api/mobile/resend_otp'] = 'Api_mobile/resend_otp';
$route['api/mobile/resend-otp'] = 'Api_mobile/resend_otp';
$route['api/mobile/save_profile'] = 'Api_mobile/save_profile';
$route['api/mobile/save-profile'] = 'Api_mobile/save_profile';
$route['api/mobile/update_profile'] = 'Api_mobile/update_profile';
$route['api/mobile/update-profile'] = 'Api_mobile/update_profile';
$route['api/mobile/profile'] = 'Api_mobile/profile';
$route['api/mobile/check'] = 'Api_mobile/check';
$route['api/mobile/check_auth'] = 'Api_mobile/check';
$route['api/mobile/check-auth'] = 'Api_mobile/check';
$route['api/mobile/refresh_session'] = 'Api_mobile/refresh_session';
$route['api/mobile/refresh-session'] = 'Api_mobile/refresh_session';
$route['api/mobile/logout'] = 'Api_mobile/logout';
$route['api/mobile/check_phone_exists'] = 'Api_mobile/check_phone_exists';
$route['api/mobile/check-phone-exists'] = 'Api_mobile/check_phone_exists';
$route['api/mobile/check-phone'] = 'Api_mobile/check_phone_exists';
$route['api/mobile/change_phone'] = 'Api_mobile/change_phone';
$route['api/mobile/change-phone'] = 'Api_mobile/change_phone';
$route['api/mobile/verify_phone_change'] = 'Api_mobile/verify_phone_change';
$route['api/mobile/verify-phone-change'] = 'Api_mobile/verify_phone_change';
$route['api/mobile/delete_account'] = 'Api_mobile/delete_account';
$route['api/mobile/delete-account'] = 'Api_mobile/delete_account';

// Frontend static flow routes
$route['about-us'] = 'About/index';
$route['projects'] = 'Projects/index';
$route['projects/ongoing'] = 'Projects/ongoing';
$route['projects/upcoming'] = 'Projects/upcoming';
$route['projects/upcomming'] = 'Projects/upcoming';
$route['projects/completed'] = 'Projects/completed';
$route['contactus'] = 'Contact/index';

// ============================================================
// ShopKart Admin Routes
// ============================================================
$route['shopkart'] = 'admin/Login/index';
$route['shopkart/login'] = 'admin/Login/index';
$route['shopkart/login/submit'] = 'admin/Login/submit';
$route['shopkart/logout'] = 'admin/Login/logout';
$route['shopkart/vendor/login'] = 'admin/Vendor_login/index';
$route['shopkart/vendor/login/submit'] = 'admin/Vendor_login/submit';
$route['shopkart/vendor/logout'] = 'admin/Vendor_login/logout';
$route['shopkart/vendor/forgot-password'] = 'admin/Vendor_login/forgot_password';
$route['shopkart/vendor/forgot-password/submit'] = 'admin/Vendor_login/forgot_submit';
$route['shopkart/vendor/reset-password'] = 'admin/Vendor_login/reset_password';
$route['shopkart/vendor/reset-password/submit'] = 'admin/Vendor_login/reset_submit';
$route['shopkart/vendor/account/password'] = 'admin/Vendor_account/password';
$route['admin/vendor/login'] = 'admin/Vendor_login/index';
$route['admin/vendor/login/submit'] = 'admin/Vendor_login/submit';
$route['admin/vendor/logout'] = 'admin/Vendor_login/logout';
$route['admin/vendor/forgot-password'] = 'admin/Vendor_login/forgot_password';
$route['admin/vendor/forgot-password/submit'] = 'admin/Vendor_login/forgot_submit';
$route['admin/vendor/reset-password'] = 'admin/Vendor_login/reset_password';
$route['admin/vendor/reset-password/submit'] = 'admin/Vendor_login/reset_submit';
$route['admin/vendor/account/password'] = 'admin/Vendor_account/password';




$route['shopkart/dashboard'] = 'admin/Dashboard/index';
// Vendors (multi-vendor)
$route['shopkart/vendors'] = 'admin/Vendors/index';
$route['shopkart/vendors/add'] = 'admin/Vendors/add';
$route['shopkart/vendors/store'] = 'admin/Vendors/store';
$route['shopkart/vendors/edit/(:num)'] = 'admin/Vendors/edit/$1';
$route['shopkart/vendors/update/(:num)'] = 'admin/Vendors/update/$1';
$route['shopkart/vendors/view/(:num)'] = 'admin/Vendors/view/$1';
$route['shopkart/vendors/delete/(:num)'] = 'admin/Vendors/delete/$1';
$route['shopkart/vendors/approve/(:num)'] = 'admin/Vendors/approve/$1';
$route['shopkart/vendors/reject/(:num)'] = 'admin/Vendors/reject/$1';
$route['shopkart/vendors/suspend/(:num)'] = 'admin/Vendors/suspend/$1';
$route['shopkart/vendors/activate/(:num)'] = 'admin/Vendors/activate/$1';
$route['shopkart/vendors/login_as/(:num)'] = 'admin/Vendors/login_as/$1';
$route['shopkart/vendors/stop_impersonate'] = 'admin/Vendors/stop_impersonate';
$route['shopkart/vendors/export'] = 'admin/Vendors/export';
$route['shopkart/vendors/reset_password/(:num)'] = 'admin/Vendors/reset_password/$1';
// Stores
$route['shopkart/stores/edit/(:num)'] = 'admin/Stores/edit/$1';
$route['shopkart/stores/edit'] = 'admin/Stores/edit';
$route['shopkart/stores/update/(:num)'] = 'admin/Stores/update/$1';
$route['shopkart/stores/razorpay'] = 'admin/Stores/razorpay';
$route['shopkart/stores/razorpay/(:num)'] = 'admin/Stores/razorpay/$1';
$route['admin/stores/razorpay'] = 'admin/Stores/razorpay';
$route['admin/stores/razorpay/(:num)'] = 'admin/Stores/razorpay/$1';
// Roles
$route['shopkart/roles'] = 'admin/Roles/index';
$route['shopkart/roles/permissions/(:num)'] = 'admin/Roles/permissions/$1';
$route['shopkart/roles/assign_admin'] = 'admin/Roles/assign_admin';
// Products
$route['shopkart/products'] = 'admin/Products/index';
$route['shopkart/products/filter'] = 'admin/Products/filter';
$route['shopkart/products/add'] = 'admin/Products/add';
$route['shopkart/products/store'] = 'admin/Products/store';
$route['shopkart/products/edit/(:num)'] = 'admin/Products/edit/$1';
$route['shopkart/products/update/(:num)'] = 'admin/Products/update/$1';
$route['shopkart/products/delete/(:num)'] = 'admin/Products/delete/$1';
$route['shopkart/products/bulk_delete'] = 'admin/Products/bulk_delete';
$route['admin/products/bulk_delete'] = 'admin/Products/bulk_delete';
$route['shopkart/products/sync_catalog'] = 'admin/Products/sync_catalog';
$route['shopkart/products/toggle/(:num)'] = 'admin/Products/toggle/$1';
$route['shopkart/products/delete_image/(:num)/(:num)'] = 'admin/Products/delete_image/$1/$2';
$route['shopkart/products/delete_variant_image/(:num)/(:num)'] = 'admin/Products/delete_variant_image/$1/$2';
$route['admin/products/delete_image/(:num)/(:num)'] = 'admin/Products/delete_image/$1/$2';
$route['admin/products/delete_variant_image/(:num)/(:num)'] = 'admin/Products/delete_variant_image/$1/$2';
$route['shopkart/products/subcategories/(:num)'] = 'admin/Products/subcategories_by_category/$1';
// Inventory
$route['shopkart/inventory'] = 'admin/Inventory/index';
$route['shopkart/inventory/view/(:num)'] = 'admin/Inventory/view/$1';
$route['shopkart/inventory/update_stock'] = 'admin/Inventory/update_stock';
$route['admin/inventory'] = 'admin/Inventory/index';
$route['admin/inventory/view/(:num)'] = 'admin/Inventory/view/$1';
$route['admin/inventory/update_stock'] = 'admin/Inventory/update_stock';
// Brands
$route['shopkart/brands'] = 'admin/Brands/index';
$route['shopkart/brands/store'] = 'admin/Brands/store';
$route['shopkart/brands/edit/(:num)'] = 'admin/Brands/edit/$1';
$route['shopkart/brands/update/(:num)'] = 'admin/Brands/update/$1';
$route['shopkart/brands/delete/(:num)'] = 'admin/Brands/delete/$1';
// Variant units
$route['shopkart/variant-units'] = 'admin/Variant_units/index';
$route['shopkart/variant-units/store'] = 'admin/Variant_units/store';
$route['shopkart/variant-units/edit/(:num)'] = 'admin/Variant_units/edit/$1';
$route['shopkart/variant-units/update/(:num)'] = 'admin/Variant_units/update/$1';
$route['shopkart/variant-units/delete/(:num)'] = 'admin/Variant_units/delete/$1';
$route['admin/variant-units'] = 'admin/Variant_units/index';
$route['admin/variant-units/store'] = 'admin/Variant_units/store';
$route['admin/variant-units/edit/(:num)'] = 'admin/Variant_units/edit/$1';
$route['admin/variant-units/update/(:num)'] = 'admin/Variant_units/update/$1';
$route['admin/variant-units/delete/(:num)'] = 'admin/Variant_units/delete/$1';
// Categories
$route['shopkart/categories'] = 'admin/Categories/index';
$route['shopkart/categories/store'] = 'admin/Categories/store';
$route['shopkart/categories/edit/(:num)'] = 'admin/Categories/edit/$1';
$route['shopkart/categories/update/(:num)'] = 'admin/Categories/update/$1';
$route['shopkart/categories/delete/(:num)'] = 'admin/Categories/delete/$1';
// Mega menu titles
$route['shopkart/categories/title_store'] = 'admin/Categories/title_store';
$route['shopkart/categories/title_update/(:num)'] = 'admin/Categories/title_update/$1';
$route['shopkart/categories/title_delete/(:num)'] = 'admin/Categories/title_delete/$1';
// Subcategories
$route['shopkart/subcategories/store'] = 'admin/Categories/sub_store';
$route['shopkart/subcategories/edit/(:num)'] = 'admin/Categories/sub_edit/$1';
$route['shopkart/subcategories/update/(:num)'] = 'admin/Categories/sub_update/$1';
$route['shopkart/subcategories/delete/(:num)'] = 'admin/Categories/sub_delete/$1';
// Banners
$route['shopkart/banners'] = 'admin/Banners/index';
$route['shopkart/banners/store'] = 'admin/Banners/store';
$route['shopkart/banners/edit/(:num)'] = 'admin/Banners/edit/$1';
$route['shopkart/banners/update/(:num)'] = 'admin/Banners/update/$1';
$route['shopkart/banners/toggle/(:num)'] = 'admin/Banners/toggle/$1';
$route['shopkart/banners/delete/(:num)'] = 'admin/Banners/delete/$1';
// Orders
$route['shopkart/orders'] = 'admin/Orders/index';
$route['shopkart/orders/view/(:num)'] = 'admin/Orders/view/$1';
$route['shopkart/orders/update_status/(:num)'] = 'admin/Orders/update_status/$1';
$route['shopkart/orders/invoice/(:num)'] = 'admin/Orders/invoice/$1';
$route['shopkart/orders/send_invoice/(:num)'] = 'admin/Orders/send_invoice/$1';
$route['shopkart/orders/void_invoice/(:num)'] = 'admin/Orders/void_invoice/$1';
$route['shopkart/orders/initiate_refund/(:num)'] = 'admin/Orders/initiate_refund/$1';
// Public signed invoice (email download → PDF)
$route['invoice/download/(:num)/(:any)'] = 'Invoice/download/$1/$2';
$route['invoice/view/(:num)/(:any)'] = 'Invoice/view/$1/$2';
// Customers
$route['shopkart/customers'] = 'admin/Customers/index';
$route['shopkart/customers/add'] = 'admin/Customers/add';
$route['shopkart/customers/store'] = 'admin/Customers/store';
$route['shopkart/customers/view/(:num)'] = 'admin/Customers/view/$1';
$route['shopkart/customers/edit/(:num)'] = 'admin/Customers/edit/$1';
$route['shopkart/customers/update/(:num)'] = 'admin/Customers/update/$1';
$route['shopkart/customers/toggle/(:num)'] = 'admin/Customers/toggle/$1';
$route['shopkart/customers/delete/(:num)'] = 'admin/Customers/delete/$1';
$route['shopkart/customers/export'] = 'admin/Customers/export';
$route['shopkart/customers/import'] = 'admin/Customers/import';
$route['shopkart/customers/import_template'] = 'admin/Customers/import_template';
$route['admin/customers'] = 'admin/Customers/index';
$route['admin/customers/add'] = 'admin/Customers/add';
$route['admin/customers/store'] = 'admin/Customers/store';
$route['admin/customers/view/(:num)'] = 'admin/Customers/view/$1';
$route['admin/customers/edit/(:num)'] = 'admin/Customers/edit/$1';
$route['admin/customers/update/(:num)'] = 'admin/Customers/update/$1';
$route['admin/customers/toggle/(:num)'] = 'admin/Customers/toggle/$1';
$route['admin/customers/delete/(:num)'] = 'admin/Customers/delete/$1';
$route['admin/customers/export'] = 'admin/Customers/export';
$route['admin/customers/import'] = 'admin/Customers/import';
$route['admin/customers/import_template'] = 'admin/Customers/import_template';
// Promo
$route['shopkart/promo'] = 'admin/Promo/index';
$route['shopkart/promo/store'] = 'admin/Promo/store';
$route['shopkart/promo/edit/(:num)'] = 'admin/Promo/edit/$1';
$route['shopkart/promo/update/(:num)'] = 'admin/Promo/update/$1';
$route['shopkart/promo/delete/(:num)'] = 'admin/Promo/delete/$1';
// Reports
$route['shopkart/reports'] = 'admin/Reports/index';
$route['shopkart/reports/export'] = 'admin/Reports/export';
$route['admin/reports'] = 'admin/Reports/index';
$route['admin/reports/export'] = 'admin/Reports/export';
$route['shopkart/coupon-report'] = 'admin/CouponReport/index';
$route['shopkart/whatsapp'] = 'admin/Whatsapp/index';
$route['shopkart/whatsapp/conversations'] = 'admin/Whatsapp/conversations';
$route['shopkart/whatsapp/thread/(:num)'] = 'admin/Whatsapp/thread/$1';
$route['shopkart/whatsapp/send'] = 'admin/Whatsapp/send';
$route['shopkart/whatsapp/start'] = 'admin/Whatsapp/start';
$route['shopkart/whatsapp/ai'] = 'admin/Whatsapp/ai';
$route['shopkart/whatsapp/ai/save'] = 'admin/Whatsapp/ai_save';
$route['shopkart/whatsapp/templates'] = 'admin/Whatsapp/templates';
$route['shopkart/whatsapp/order-templates'] = 'admin/Whatsapp/order_templates';
$route['shopkart/whatsapp/order-templates/create'] = 'admin/Whatsapp/order_templates_create';
$route['shopkart/whatsapp/templates/add'] = 'admin/Whatsapp/template_form';
$route['shopkart/whatsapp/templates/view/(:num)'] = 'admin/Whatsapp/template_view/$1';
$route['shopkart/whatsapp/templates/edit/(:num)'] = 'admin/Whatsapp/template_form/$1';
$route['shopkart/whatsapp/templates/save'] = 'admin/Whatsapp/template_save';
$route['shopkart/whatsapp/templates/save/(:num)'] = 'admin/Whatsapp/template_save/$1';
$route['shopkart/whatsapp/templates/delete/(:num)'] = 'admin/Whatsapp/template_delete/$1';
$route['shopkart/whatsapp/templates/sync'] = 'admin/Whatsapp/template_sync';
$route['shopkart/whatsapp/templates/push/(:num)'] = 'admin/Whatsapp/template_push/$1';
$route['shopkart/whatsapp/templates/seed-seo-report'] = 'admin/Whatsapp/template_seed_seo_report';
$route['shopkart/whatsapp/campaigns'] = 'admin/Whatsapp/campaigns';
$route['shopkart/whatsapp/campaigns/add'] = 'admin/Whatsapp/campaign_form';
$route['shopkart/whatsapp/campaigns/save'] = 'admin/Whatsapp/campaign_save';
$route['shopkart/whatsapp/campaigns/view/(:num)'] = 'admin/Whatsapp/campaign_view/$1';
$route['shopkart/whatsapp/campaigns/send/(:num)'] = 'admin/Whatsapp/campaign_send/$1';
$route['shopkart/whatsapp/campaigns/stats/(:num)'] = 'admin/Whatsapp/campaign_stats/$1';
$route['admin/whatsapp'] = 'admin/Whatsapp/index';
$route['admin/whatsapp/conversations'] = 'admin/Whatsapp/conversations';
$route['admin/whatsapp/thread/(:num)'] = 'admin/Whatsapp/thread/$1';
$route['admin/whatsapp/send'] = 'admin/Whatsapp/send';
$route['admin/whatsapp/start'] = 'admin/Whatsapp/start';
$route['admin/whatsapp/thread_control']['POST'] = 'admin/Whatsapp/thread_control';
$route['admin/whatsapp/ai'] = 'admin/Whatsapp/ai';
$route['admin/whatsapp/ai/save'] = 'admin/Whatsapp/ai_save';
$route['admin/whatsapp/templates'] = 'admin/Whatsapp/templates';
$route['admin/whatsapp/order-templates'] = 'admin/Whatsapp/order_templates';
$route['admin/whatsapp/order-templates/create'] = 'admin/Whatsapp/order_templates_create';
$route['admin/whatsapp/templates/add'] = 'admin/Whatsapp/template_form';
$route['admin/whatsapp/templates/view/(:num)'] = 'admin/Whatsapp/template_view/$1';
$route['admin/whatsapp/templates/edit/(:num)'] = 'admin/Whatsapp/template_form/$1';
$route['admin/whatsapp/templates/save'] = 'admin/Whatsapp/template_save';
$route['admin/whatsapp/templates/save/(:num)'] = 'admin/Whatsapp/template_save/$1';
$route['admin/whatsapp/templates/delete/(:num)'] = 'admin/Whatsapp/template_delete/$1';
$route['admin/whatsapp/templates/sync'] = 'admin/Whatsapp/template_sync';
$route['admin/whatsapp/templates/push/(:num)'] = 'admin/Whatsapp/template_push/$1';
$route['admin/whatsapp/templates/seed-seo-report'] = 'admin/Whatsapp/template_seed_seo_report';
$route['admin/whatsapp/campaigns'] = 'admin/Whatsapp/campaigns';
$route['admin/whatsapp/campaigns/add'] = 'admin/Whatsapp/campaign_form';
$route['admin/whatsapp/campaigns/save'] = 'admin/Whatsapp/campaign_save';
$route['admin/whatsapp/campaigns/view/(:num)'] = 'admin/Whatsapp/campaign_view/$1';
$route['admin/whatsapp/campaigns/send/(:num)'] = 'admin/Whatsapp/campaign_send/$1';
$route['admin/whatsapp/campaigns/stats/(:num)'] = 'admin/Whatsapp/campaign_stats/$1';
$route['shopkart/whatsapp-report'] = 'admin/Whatsapp_report/index';
$route['shopkart/whatsapp-report/view/(:num)'] = 'admin/Whatsapp_report/view/$1';
$route['shopkart/whatsapp-report/resend/(:num)'] = 'admin/Whatsapp_report/resend/$1';
$route['admin/whatsapp/billing'] = 'admin/Whatsapp_billing/index';
$route['admin/whatsapp/billing/export'] = 'admin/Whatsapp_billing/export_csv';
$route['admin/whatsapp/billing/account'] = 'admin/Whatsapp_billing/save_account';
$route['admin/whatsapp/billing/sync-account'] = 'admin/Whatsapp_billing/sync_account';
$route['admin/whatsapp/billing/sync-meta'] = 'admin/Whatsapp_billing/sync_meta';
$route['admin/whatsapp/billing/number/(:any)'] = 'admin/Whatsapp_billing/number_detail/$1';
$route['admin/whatsapp/billing/number-export/(:any)'] = 'admin/Whatsapp_billing/export_number_csv/$1';
$route['admin/whatsapp/tokens'] = 'admin/Whatsapp_billing/tokens';
$route['shopkart/whatsapp/tokens'] = 'admin/Whatsapp_billing/tokens';
$route['shopkart/whatsapp/billing'] = 'admin/Whatsapp_billing/index';
$route['shopkart/whatsapp/billing/export'] = 'admin/Whatsapp_billing/export_csv';
$route['shopkart/whatsapp/billing/account'] = 'admin/Whatsapp_billing/save_account';
$route['shopkart/whatsapp/billing/sync-account'] = 'admin/Whatsapp_billing/sync_account';
$route['admin/whatsapp-report'] = 'admin/Whatsapp_report/index';
$route['admin/whatsapp-report/view/(:num)'] = 'admin/Whatsapp_report/view/$1';
$route['admin/whatsapp-report/resend/(:num)'] = 'admin/Whatsapp_report/resend/$1';

// SaaS billing / AI usage
$route['shopkart/saas-billing'] = 'admin/Saas_billing/index';
$route['shopkart/saas-billing/daily'] = 'admin/Saas_billing/daily';
$route['shopkart/saas-billing/requests'] = 'admin/Saas_billing/requests';
$route['shopkart/saas-billing/requests/view/(:any)'] = 'admin/Saas_billing/request_view/$1';
$route['shopkart/saas-billing/amounts'] = 'admin/Saas_billing/amounts';
$route['shopkart/saas-billing/amounts/save'] = 'admin/Saas_billing/amount_save';
$route['shopkart/saas-billing/amounts/delete/(:num)'] = 'admin/Saas_billing/amount_delete/$1';
$route['shopkart/saas-billing/run_job'] = 'admin/Saas_billing/run_job';
$route['admin/saas-billing'] = 'admin/Saas_billing/index';
$route['admin/saas-billing/daily'] = 'admin/Saas_billing/daily';
$route['admin/saas-billing/requests'] = 'admin/Saas_billing/requests';
$route['admin/saas-billing/requests/view/(:any)'] = 'admin/Saas_billing/request_view/$1';
$route['admin/saas-billing/amounts'] = 'admin/Saas_billing/amounts';
$route['admin/saas-billing/amounts/save'] = 'admin/Saas_billing/amount_save';
$route['admin/saas-billing/amounts/delete/(:num)'] = 'admin/Saas_billing/amount_delete/$1';
$route['admin/saas-billing/run_job'] = 'admin/Saas_billing/run_job';
$route['cron/saas_daily_bills'] = 'Cron/saas_daily_bills';
$route['shopkart-api/saas/ai-requests']['POST'] = 'api/Sk_Saas_Billing/ai_requests';
$route['api/saas/ai-requests']['POST'] = 'api/Sk_Saas_Billing/ai_requests';

// Settings
$route['shopkart/settings'] = 'admin/Settings/index';
$route['shopkart/settings/update'] = 'admin/Settings/update';
$route['shopkart/settings/test_smtp'] = 'admin/Settings/test_smtp';
$route['shopkart/settings/run_sql'] = 'admin/Settings/run_sql';
$route['admin/meta'] = 'admin/Meta/index';
$route['admin/meta/connect'] = 'admin/Meta/connect';
$route['admin/meta/callback'] = 'admin/Meta/callback';
$route['admin/meta/exchange'] = 'admin/Meta/exchange';
$route['admin/meta/save_app'] = 'admin/Meta/save_app';
$route['admin/meta/agent'] = 'admin/Meta_agent/index';
$route['admin/meta/agent/action']['POST'] = 'admin/Meta_agent/action';

$route['admin/whatsapp_requests'] = 'admin/Whatsapp_requests/index';
$route['admin/whatsapp_requests/submit'] = 'admin/Whatsapp_requests/submit';
$route['admin/whatsapp_requests/vendor_exchange'] = 'admin/Whatsapp_requests/vendor_exchange';
$route['admin/whatsapp_requests/vendor_set_default'] = 'admin/Whatsapp_requests/vendor_set_default';
$route['admin/whatsapp_requests/vendor_set_status'] = 'admin/Whatsapp_requests/vendor_set_status';
$route['admin/whatsapp_requests/pending'] = 'admin/Whatsapp_requests/pending';
$route['admin/whatsapp_requests/exchange'] = 'admin/Whatsapp_requests/exchange';
$route['admin/whatsapp_requests/coexistence_exchange'] = 'admin/Whatsapp_requests/coexistence_exchange';
$route['admin/whatsapp_requests/catalog_exchange'] = 'admin/Whatsapp_requests/catalog_exchange';
$route['admin/whatsapp_requests/approve/(:num)'] = 'admin/Whatsapp_requests/approve/$1';
$route['admin/whatsapp_requests/reject/(:num)'] = 'admin/Whatsapp_requests/reject/$1';
$route['admin/whatsapp_requests/set_account_status/(:num)'] = 'admin/Whatsapp_requests/set_account_status/$1';
$route['shopkart/whatsapp_requests'] = 'admin/Whatsapp_requests/index';
$route['shopkart/whatsapp_requests/submit'] = 'admin/Whatsapp_requests/submit';
$route['shopkart/whatsapp_requests/vendor_exchange'] = 'admin/Whatsapp_requests/vendor_exchange';
$route['shopkart/whatsapp_requests/vendor_set_default'] = 'admin/Whatsapp_requests/vendor_set_default';
$route['shopkart/whatsapp_requests/vendor_set_status'] = 'admin/Whatsapp_requests/vendor_set_status';
$route['shopkart/whatsapp_requests/pending'] = 'admin/Whatsapp_requests/pending';
$route['shopkart/whatsapp_requests/exchange'] = 'admin/Whatsapp_requests/exchange';
$route['shopkart/whatsapp_requests/coexistence_exchange'] = 'admin/Whatsapp_requests/coexistence_exchange';
$route['shopkart/whatsapp_requests/catalog_exchange'] = 'admin/Whatsapp_requests/catalog_exchange';
$route['shopkart/whatsapp_requests/approve/(:num)'] = 'admin/Whatsapp_requests/approve/$1';
$route['shopkart/whatsapp_requests/reject/(:num)'] = 'admin/Whatsapp_requests/reject/$1';
$route['shopkart/whatsapp_requests/set_account_status/(:num)'] = 'admin/Whatsapp_requests/set_account_status/$1';
$route['admin/settings'] = 'admin/Settings/index';
$route['admin/settings/update'] = 'admin/Settings/update';
$route['admin/settings/test_smtp'] = 'admin/Settings/test_smtp';
$route['admin/settings/run_sql'] = 'admin/Settings/run_sql';
$route['admin/settings/test_isms'] = 'admin/Settings/test_isms';
$route['admin/settings/save_isms'] = 'admin/Settings/save_isms';
$route['admin/settings/save_test_otp'] = 'admin/Settings/save_test_otp';
$route['shopkart/settings/test_isms'] = 'admin/Settings/test_isms';
$route['shopkart/settings/save_isms'] = 'admin/Settings/save_isms';
$route['admin/automation_tasks'] = 'admin/Automation_tasks/index';
$route['admin/automation_tasks/create'] = 'admin/Automation_tasks/create';
$route['admin/automation_tasks/store'] = 'admin/Automation_tasks/store';
$route['admin/automation_tasks/edit/(:num)'] = 'admin/Automation_tasks/edit/$1';
$route['admin/automation_tasks/update/(:num)'] = 'admin/Automation_tasks/update/$1';
$route['admin/automation_tasks/delete/(:num)'] = 'admin/Automation_tasks/delete/$1';
$route['shopkart/settings/save_test_otp'] = 'admin/Settings/save_test_otp';
// Mobile API Explorer (Postman-style customer API docs + live tester)
$route['shopkart/api-explorer'] = 'admin/Api_explorer/index';
// Reviews (admin)
$route['shopkart/wishlists'] = 'admin/Wishlists/index';
$route['shopkart/wishlists/delete/(:num)'] = 'admin/Wishlists/delete/$1';
$route['shopkart/wishlists/delete_user/(:num)'] = 'admin/Wishlists/delete_user/$1';

$route['shopkart/reviews'] = 'admin/Reviews/index';
$route['shopkart/reviews/approve/(:num)'] = 'admin/Reviews/approve/$1';
$route['shopkart/reviews/reject/(:num)']  = 'admin/Reviews/reject/$1';
$route['shopkart/reviews/delete/(:num)']  = 'admin/Reviews/delete/$1';
// Contacts (admin)
$route['shopkart/contacts'] = 'admin/Contacts/index';
$route['shopkart/contacts/view/(:num)'] = 'admin/Contacts/view/$1';
$route['shopkart/contacts/mark_read/(:num)'] = 'admin/Contacts/mark_read/$1';
$route['shopkart/contacts/delete/(:num)'] = 'admin/Contacts/delete/$1';
// Blogs (admin)
$route['shopkart/blogs'] = 'admin/Blogs/index';
$route['shopkart/blogs/store'] = 'admin/Blogs/store';
$route['shopkart/blogs/edit/(:num)'] = 'admin/Blogs/edit/$1';
$route['shopkart/blogs/update/(:num)'] = 'admin/Blogs/update/$1';
$route['shopkart/blogs/toggle/(:num)'] = 'admin/Blogs/toggle/$1';
$route['shopkart/blogs/delete/(:num)'] = 'admin/Blogs/delete/$1';
// SEO Manager
$route['shopkart/seo'] = 'admin/Seo/index';
$route['shopkart/seo/edit_page/(:num)'] = 'admin/Seo/edit_page/$1';
$route['shopkart/seo/update_page/(:num)'] = 'admin/Seo/update_page/$1';
$route['shopkart/seo/update_global'] = 'admin/Seo/update_global';
// Testimonials (admin)
$route['shopkart/testimonials'] = 'admin/Testimonials/index';
$route['shopkart/testimonials/store'] = 'admin/Testimonials/store';
$route['shopkart/testimonials/edit/(:num)'] = 'admin/Testimonials/edit/$1';
$route['shopkart/testimonials/update/(:num)'] = 'admin/Testimonials/update/$1';
$route['shopkart/testimonials/toggle/(:num)'] = 'admin/Testimonials/toggle/$1';
$route['shopkart/testimonials/delete/(:num)'] = 'admin/Testimonials/delete/$1';

// ============================================================
// ShopKart REST API Routes
// ============================================================
// Auth
$route['shopkart-api/register']['POST']    = 'api/Sk_Auth/register';
$route['shopkart-api/check-availability']['GET']  = 'api/Sk_Auth/check_availability';
$route['shopkart-api/check-availability']['POST'] = 'api/Sk_Auth/check_availability';
$route['shopkart-api/login']['POST']       = 'api/Sk_Auth/login';
$route['shopkart-api/otp-request']['POST'] = 'api/Sk_Auth/otp_request';
$route['shopkart-api/otp-verify']['POST']  = 'api/Sk_Auth/otp_verify';
$route['shopkart-api/forgot-password']['POST'] = 'api/Sk_Auth/forgot_password';
$route['shopkart-api/forgot-password/verify']['POST'] = 'api/Sk_Auth/verify_reset_code';
$route['shopkart-api/reset-password']['POST'] = 'api/Sk_Auth/reset_password';
$route['shopkart-api/logout']['POST'] = 'api/Sk_Auth/logout';
$route['shopkart-api/user/delete-account']['POST'] = 'api/Sk_Auth/delete_account';
$route['shopkart-api/user/delete-account']['DELETE'] = 'api/Sk_Auth/delete_account';
// Products
$route['shopkart-api/variant-units']['GET'] = 'api/Sk_Variant_unit/index';
$route['shopkart-api/products']['GET'] = 'api/Sk_Product/index';
$route['shopkart-api/products/recommended']['GET'] = 'api/Sk_Product/recommended';
$route['shopkart-api/products/offers']['GET'] = 'api/Sk_Product/offers';
$route['shopkart-api/products/combo-offers']['GET'] = 'api/Sk_Product/combo_offers';
$route['shopkart-api/products/new-arrivals']['GET'] = 'api/Sk_Product/new_arrivals';
$route['shopkart-api/products/top-selling']['GET'] = 'api/Sk_Product/top_selling';
$route['shopkart-api/product/(:any)']['GET'] = 'api/Sk_Product/show/$1';
$route['shopkart-api/categories']['GET'] = 'api/Sk_Category/index';
$route['shopkart-api/nav-menu']['GET']   = 'api/Sk_NavMenu/index';
$route['shopkart-api/banners']['GET']             = 'api/Sk_Banner/index';
$route['shopkart-api/offer-banner']['GET']        = 'api/Sk_Banner/offer';
$route['shopkart-api/collection-banners']['GET']  = 'api/Sk_Banner/collection';
$route['shopkart-api/search']['GET'] = 'api/Sk_Product/search';
// Cart
$route['shopkart-api/cart']['GET'] = 'api/Sk_Cart/index';
$route['shopkart-api/cart/products']['GET'] = 'api/Sk_Cart/products';
$route['shopkart-api/cart/suggestions']['GET'] = 'api/Sk_Cart/suggestions';
$route['shopkart-api/cart/add']['POST'] = 'api/Sk_Cart/add';
$route['shopkart-api/cart/update']['POST'] = 'api/Sk_Cart/update';
$route['shopkart-api/cart/remove']['POST'] = 'api/Sk_Cart/remove';
$route['shopkart-api/cart/clear']['POST'] = 'api/Sk_Cart/clear';
$route['shopkart-api/cart/merge']['POST'] = 'api/Sk_Cart/merge';
// Wishlist
$route['shopkart-api/wishlist']['GET'] = 'api/Sk_User/wishlist';
$route['shopkart-api/wishlist/toggle']['POST'] = 'api/Sk_User/wishlist_toggle';
// Orders
$route['shopkart-api/checkout']['POST'] = 'api/Sk_Order/checkout';
$route['shopkart-api/orders']['GET'] = 'api/Sk_Order/index';
$route['shopkart-api/order/(:num)']['GET']          = 'api/Sk_Order/show/$1';
$route['shopkart-api/order/(:num)/cancel']['POST']   = 'api/Sk_Order/cancel/$1';
$route['shopkart-api/order/(:num)/invoice']['GET']   = 'api/Sk_Order/invoice/$1';
$route['shopkart-api/order/(:num)/invoice/download']['GET'] = 'api/Sk_Order/invoice_download/$1';
$route['shopkart-api/shipping/track']['POST'] = 'api/Sk_Shipping/track';
$route['shopkart-api/whatsapp/webhook']['GET']  = 'api/Sk_Whatsapp_webhook/index';
$route['shopkart-api/whatsapp/webhook']['POST'] = 'api/Sk_Whatsapp_webhook/index';
$route['shopkart-api/whatsapp/flow/address']['POST'] = 'api/Sk_Whatsapp_flow/address';
$route['shopkart-api/whatsapp/flow/studio']['POST'] = 'api/Sk_Whatsapp_flow/studio';
$route['shopkart-api/whatsapp/flow/dvm']['POST'] = 'api/Sk_Whatsapp_flow/dvm';

// WhatsApp Flow Studio
$route['admin/whatsapp/flow-studio'] = 'admin/Whatsapp_flow_studio/index';
$route['admin/whatsapp/flow-studio/create'] = 'admin/Whatsapp_flow_studio/create';
$route['admin/whatsapp/flow-studio/edit/(:num)'] = 'admin/Whatsapp_flow_studio/edit/$1';
$route['admin/whatsapp/flow-studio/save/(:num)'] = 'admin/Whatsapp_flow_studio/save/$1';
$route['admin/whatsapp/flow-studio/validate/(:num)'] = 'admin/Whatsapp_flow_studio/validate_json/$1';
$route['admin/whatsapp/flow-studio/clone/(:num)'] = 'admin/Whatsapp_flow_studio/clone_flow/$1';
$route['admin/whatsapp/flow-studio/delete/(:num)'] = 'admin/Whatsapp_flow_studio/delete/$1';
$route['admin/whatsapp/flow-studio/publish/(:num)'] = 'admin/Whatsapp_flow_studio/publish/$1';
// Alias avoids Hostinger CDN Integrity false-positives on GET/paths named "publish"
$route['admin/whatsapp/flow-studio/release/(:num)'] = 'admin/Whatsapp_flow_studio/publish/$1';
$route['admin/whatsapp/flow-studio/deprecate/(:num)'] = 'admin/Whatsapp_flow_studio/deprecate/$1';
$route['admin/whatsapp/flow-studio/export/(:num)'] = 'admin/Whatsapp_flow_studio/export_json/$1';
$route['admin/whatsapp/flow-studio/import/(:num)'] = 'admin/Whatsapp_flow_studio/import_json/$1';
$route['admin/whatsapp/flow-studio/versions/(:num)'] = 'admin/Whatsapp_flow_studio/versions/$1';
$route['admin/whatsapp/flow-studio/restore/(:num)/(:num)'] = 'admin/Whatsapp_flow_studio/restore_version/$1/$2';
$route['admin/whatsapp/flow-studio/sync'] = 'admin/Whatsapp_flow_studio/sync';
$route['admin/whatsapp/flow-studio/submissions'] = 'admin/Whatsapp_flow_studio/submissions';
$route['admin/whatsapp/flow-studio/submissions/(:num)'] = 'admin/Whatsapp_flow_studio/submissions/$1';
$route['admin/whatsapp/flow-studio/seed-seo-report'] = 'admin/Whatsapp_flow_studio/seed_seo_report';
$route['admin/whatsapp/flow-studio/seed-dvm-flow'] = 'admin/Whatsapp_flow_studio/seed_dvm_flow';
$route['admin/whatsapp/dvm-enquiries'] = 'admin/Whatsapp_flow_studio/dvm_enquiries';
$route['admin/whatsapp/dvm-enquiries/status/(:num)'] = 'admin/Whatsapp_flow_studio/dvm_enquiry_status/$1';
$route['admin/whatsapp/dvm-enquiries/export'] = 'admin/Whatsapp_flow_studio/export_dvm_enquiries';
$route['admin/whatsapp/flow-studio/send-seo-report'] = 'admin/Whatsapp_flow_studio/send_seo_report';
$route['admin/whatsapp/flow-studio/send-preview/(:num)'] = 'admin/Whatsapp_flow_studio/send_preview/$1';
$route['admin/whatsapp/flow-studio/send-customers'] = 'admin/Whatsapp_flow_studio/send_customers';
$route['admin/whatsapp/flow-studio/send-customer/(:num)'] = 'admin/Whatsapp_flow_studio/send_customer/$1';
$route['admin/whatsapp/flow-studio/send-upload-pdf'] = 'admin/Whatsapp_flow_studio/send_upload_pdf';
$route['admin/whatsapp/flow-studio/upload-entry-media'] = 'admin/Whatsapp_flow_studio/upload_entry_media';
$route['admin/whatsapp/flow-studio/create-template/(:num)'] = 'admin/Whatsapp_flow_studio/create_flow_template/$1';
$route['admin/whatsapp/flow-studio/sync-templates/(:num)'] = 'admin/Whatsapp_flow_studio/sync_flow_templates/$1';
$route['admin/whatsapp/flow-studio/send-one'] = 'admin/Whatsapp_flow_studio/send_one';
$route['admin/whatsapp/flow-studio/window-check'] = 'admin/Whatsapp_flow_studio/window_check';
$route['admin/whatsapp/flow-campaigns'] = 'admin/Whatsapp_flow_studio/campaigns';
$route['admin/whatsapp/flow-campaigns/add'] = 'admin/Whatsapp_flow_studio/campaign_form';
$route['admin/whatsapp/flow-campaigns/save'] = 'admin/Whatsapp_flow_studio/campaign_save';
$route['admin/whatsapp/flow-campaigns/view/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_view/$1';
$route['admin/whatsapp/flow-campaigns/send/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_send/$1';
$route['admin/whatsapp/flow-campaigns/status/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_status/$1';
$route['admin/whatsapp/flow-campaigns/stats/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_stats/$1';
$route['admin/whatsapp/flow-campaigns/preview/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_preview/$1';
$route['admin/whatsapp/flow-responses'] = 'admin/Whatsapp_flow_studio/responses';
$route['admin/whatsapp/flow-responses/view/(:num)'] = 'admin/Whatsapp_flow_studio/response_detail/$1';
$route['admin/whatsapp/flow-responses/export'] = 'admin/Whatsapp_flow_studio/export_responses';
$route['shopkart/whatsapp/flow-studio'] = 'admin/Whatsapp_flow_studio/index';
$route['shopkart/whatsapp/flow-studio/create'] = 'admin/Whatsapp_flow_studio/create';
$route['shopkart/whatsapp/flow-studio/edit/(:num)'] = 'admin/Whatsapp_flow_studio/edit/$1';
$route['shopkart/whatsapp/flow-studio/save/(:num)'] = 'admin/Whatsapp_flow_studio/save/$1';
$route['shopkart/whatsapp/flow-studio/validate/(:num)'] = 'admin/Whatsapp_flow_studio/validate_json/$1';
$route['shopkart/whatsapp/flow-studio/clone/(:num)'] = 'admin/Whatsapp_flow_studio/clone_flow/$1';
$route['shopkart/whatsapp/flow-studio/delete/(:num)'] = 'admin/Whatsapp_flow_studio/delete/$1';
$route['shopkart/whatsapp/flow-studio/publish/(:num)'] = 'admin/Whatsapp_flow_studio/publish/$1';
$route['shopkart/whatsapp/flow-studio/release/(:num)'] = 'admin/Whatsapp_flow_studio/publish/$1';
$route['shopkart/whatsapp/flow-studio/deprecate/(:num)'] = 'admin/Whatsapp_flow_studio/deprecate/$1';
$route['shopkart/whatsapp/flow-studio/export/(:num)'] = 'admin/Whatsapp_flow_studio/export_json/$1';
$route['shopkart/whatsapp/flow-studio/import/(:num)'] = 'admin/Whatsapp_flow_studio/import_json/$1';
$route['shopkart/whatsapp/flow-studio/versions/(:num)'] = 'admin/Whatsapp_flow_studio/versions/$1';
$route['shopkart/whatsapp/flow-studio/restore/(:num)/(:num)'] = 'admin/Whatsapp_flow_studio/restore_version/$1/$2';
$route['shopkart/whatsapp/flow-studio/sync'] = 'admin/Whatsapp_flow_studio/sync';
$route['shopkart/whatsapp/flow-studio/submissions'] = 'admin/Whatsapp_flow_studio/submissions';
$route['shopkart/whatsapp/flow-studio/submissions/(:num)'] = 'admin/Whatsapp_flow_studio/submissions/$1';
$route['shopkart/whatsapp/flow-studio/seed-seo-report'] = 'admin/Whatsapp_flow_studio/seed_seo_report';
$route['shopkart/whatsapp/flow-studio/seed-dvm-flow'] = 'admin/Whatsapp_flow_studio/seed_dvm_flow';
$route['shopkart/whatsapp/dvm-enquiries'] = 'admin/Whatsapp_flow_studio/dvm_enquiries';
$route['shopkart/whatsapp/dvm-enquiries/status/(:num)'] = 'admin/Whatsapp_flow_studio/dvm_enquiry_status/$1';
$route['shopkart/whatsapp/dvm-enquiries/export'] = 'admin/Whatsapp_flow_studio/export_dvm_enquiries';
$route['shopkart/whatsapp/flow-studio/send-seo-report'] = 'admin/Whatsapp_flow_studio/send_seo_report';
$route['shopkart/whatsapp/flow-studio/send-preview/(:num)'] = 'admin/Whatsapp_flow_studio/send_preview/$1';
$route['shopkart/whatsapp/flow-studio/send-customers'] = 'admin/Whatsapp_flow_studio/send_customers';
$route['shopkart/whatsapp/flow-studio/send-customer/(:num)'] = 'admin/Whatsapp_flow_studio/send_customer/$1';
$route['shopkart/whatsapp/flow-studio/send-upload-pdf'] = 'admin/Whatsapp_flow_studio/send_upload_pdf';
$route['shopkart/whatsapp/flow-studio/upload-entry-media'] = 'admin/Whatsapp_flow_studio/upload_entry_media';
$route['shopkart/whatsapp/flow-studio/create-template/(:num)'] = 'admin/Whatsapp_flow_studio/create_flow_template/$1';
$route['shopkart/whatsapp/flow-studio/sync-templates/(:num)'] = 'admin/Whatsapp_flow_studio/sync_flow_templates/$1';
$route['shopkart/whatsapp/flow-studio/send-one'] = 'admin/Whatsapp_flow_studio/send_one';
$route['shopkart/whatsapp/flow-studio/window-check'] = 'admin/Whatsapp_flow_studio/window_check';
$route['shopkart/whatsapp/flow-campaigns'] = 'admin/Whatsapp_flow_studio/campaigns';
$route['shopkart/whatsapp/flow-campaigns/add'] = 'admin/Whatsapp_flow_studio/campaign_form';
$route['shopkart/whatsapp/flow-campaigns/save'] = 'admin/Whatsapp_flow_studio/campaign_save';
$route['shopkart/whatsapp/flow-campaigns/view/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_view/$1';
$route['shopkart/whatsapp/flow-campaigns/send/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_send/$1';
$route['shopkart/whatsapp/flow-campaigns/status/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_status/$1';
$route['shopkart/whatsapp/flow-campaigns/stats/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_stats/$1';
$route['shopkart/whatsapp/flow-campaigns/preview/(:num)'] = 'admin/Whatsapp_flow_studio/campaign_preview/$1';
$route['shopkart/whatsapp/flow-responses'] = 'admin/Whatsapp_flow_studio/responses';
$route['shopkart/whatsapp/flow-responses/view/(:num)'] = 'admin/Whatsapp_flow_studio/response_detail/$1';
$route['shopkart/whatsapp/flow-responses/export'] = 'admin/Whatsapp_flow_studio/export_responses';

$route['admin/whatsapp/shop-steps'] = 'admin/Whatsapp/shop_steps';
$route['shopkart/whatsapp/shop-steps'] = 'admin/Whatsapp/shop_steps';
$route['admin/whatsapp/ai-sales-steps'] = 'admin/Whatsapp/ai_sales_steps';
$route['shopkart/whatsapp/ai-sales-steps'] = 'admin/Whatsapp/ai_sales_steps';
$route['admin/whatsapp/payment-connect'] = 'admin/Whatsapp/payment_connect';
$route['shopkart/whatsapp/payment-connect'] = 'admin/Whatsapp/payment_connect';
// Meta Business Agent commerce connectors (API key auth; tenant from phone_number_id)
// Base connector status endpoint (e.g. https://talkaipilot.com/shopkart-api/meta-agent/connectors/1389144424278347)
$route['shopkart-api/meta-agent/connectors/(:any)']['GET']                          = 'api/Sk_Meta_agent_connectors/index/$1';
$route['shopkart-api/meta-agent/connectors/(:any)']['POST']                         = 'api/Sk_Meta_agent_connectors/index/$1';
$route['meta-agent/connectors/(:any)']['GET']                                       = 'api/Sk_Meta_agent_connectors/index/$1';
$route['meta-agent/connectors/(:any)']['POST']                                      = 'api/Sk_Meta_agent_connectors/index/$1';
// Multi-item Cart Management routes
$route['shopkart-api/meta-agent/connectors/(:any)/cart']['GET']                  = 'api/Sk_Meta_agent_connectors/get_cart/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/cart']['POST']                 = 'api/Sk_Meta_agent_connectors/get_cart/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/cart/items']['POST']           = 'api/Sk_Meta_agent_connectors/add_cart_item/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/cart/items/(:any)']['PUT']    = 'api/Sk_Meta_agent_connectors/update_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/cart/items/(:any)']['POST']   = 'api/Sk_Meta_agent_connectors/update_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/cart/items/(:any)']['DELETE'] = 'api/Sk_Meta_agent_connectors/remove_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/cart/discount']['POST']        = 'api/Sk_Meta_agent_connectors/apply_discount_code/$1';
// Direct tool-name aliases
$route['shopkart-api/meta-agent/connectors/(:any)/get_cart']['GET']              = 'api/Sk_Meta_agent_connectors/get_cart/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_cart']['POST']             = 'api/Sk_Meta_agent_connectors/get_cart/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/add_cart_item']['POST']        = 'api/Sk_Meta_agent_connectors/add_cart_item/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/update_cart_item']['PUT']      = 'api/Sk_Meta_agent_connectors/update_cart_item/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/update_cart_item']['POST']     = 'api/Sk_Meta_agent_connectors/update_cart_item/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/update_cart_item/(:any)']['PUT']  = 'api/Sk_Meta_agent_connectors/update_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/update_cart_item/(:any)']['POST'] = 'api/Sk_Meta_agent_connectors/update_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/remove_cart_item']['DELETE']   = 'api/Sk_Meta_agent_connectors/remove_cart_item/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/remove_cart_item']['POST']     = 'api/Sk_Meta_agent_connectors/remove_cart_item/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/remove_cart_item/(:any)']['DELETE'] = 'api/Sk_Meta_agent_connectors/remove_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/remove_cart_item/(:any)']['POST']   = 'api/Sk_Meta_agent_connectors/remove_cart_item/$1/$2';
$route['shopkart-api/meta-agent/connectors/(:any)/apply_discount_code']['POST']  = 'api/Sk_Meta_agent_connectors/apply_discount_code/$1';

$route['shopkart-api/meta-agent/connectors/(:any)/get_main_menu']['GET']          = 'api/Sk_Meta_agent_connectors/get_main_menu/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_main_menu']['POST']         = 'api/Sk_Meta_agent_connectors/get_main_menu/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_offers']['GET']             = 'api/Sk_Meta_agent_connectors/get_offers/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_offers']['POST']            = 'api/Sk_Meta_agent_connectors/get_offers/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/track_order']['GET']            = 'api/Sk_Meta_agent_connectors/get_order_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/track_order']['POST']           = 'api/Sk_Meta_agent_connectors/get_order_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_categories']['GET']          = 'api/Sk_Meta_agent_connectors/get_categories/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_categories']['POST']         = 'api/Sk_Meta_agent_connectors/get_categories/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/search_products']['GET']        = 'api/Sk_Meta_agent_connectors/search_products/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/search_products']['POST']       = 'api/Sk_Meta_agent_connectors/search_products/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/identify_customer']['POST']     = 'api/Sk_Meta_agent_connectors/identify_customer/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/create_customer']['POST']       = 'api/Sk_Meta_agent_connectors/create_customer/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/update_customer']['POST']       = 'api/Sk_Meta_agent_connectors/update_customer/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_customer']['GET']           = 'api/Sk_Meta_agent_connectors/get_customer/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_customer']['POST']          = 'api/Sk_Meta_agent_connectors/get_customer/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_product']['GET']            = 'api/Sk_Meta_agent_connectors/get_product/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_product']['POST']           = 'api/Sk_Meta_agent_connectors/get_product/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_product_details']['GET']    = 'api/Sk_Meta_agent_connectors/get_product_details/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_product_details']['POST']   = 'api/Sk_Meta_agent_connectors/get_product_details/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_product_price']['GET']      = 'api/Sk_Meta_agent_connectors/get_product_price/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_product_price']['POST']     = 'api/Sk_Meta_agent_connectors/get_product_price/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/check_stock']['GET']            = 'api/Sk_Meta_agent_connectors/check_stock/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/check_stock']['POST']           = 'api/Sk_Meta_agent_connectors/check_stock/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/calculate_order_total']['POST'] = 'api/Sk_Meta_agent_connectors/calculate_order_total/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/create_order']['POST']          = 'api/Sk_Meta_agent_connectors/create_order/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_order']['GET']              = 'api/Sk_Meta_agent_connectors/get_order/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_order']['POST']             = 'api/Sk_Meta_agent_connectors/get_order/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/confirm_order_summary']['POST'] = 'api/Sk_Meta_agent_connectors/confirm_order_summary/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/create_payment_link']['POST']   = 'api/Sk_Meta_agent_connectors/create_payment_link/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_payment_status']['GET']     = 'api/Sk_Meta_agent_connectors/get_payment_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_payment_status']['POST']    = 'api/Sk_Meta_agent_connectors/get_payment_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/generate_invoice']['POST']      = 'api/Sk_Meta_agent_connectors/generate_invoice/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/handover_to_human']['POST']     = 'api/Sk_Meta_agent_connectors/handover_to_human/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/human_handoff']['POST']         = 'api/Sk_Meta_agent_connectors/human_handoff/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_tenant_config']['GET']      = 'api/Sk_Meta_agent_connectors/get_tenant_config/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_tenant_config']['POST']     = 'api/Sk_Meta_agent_connectors/get_tenant_config/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/save_conversation_state']['POST'] = 'api/Sk_Meta_agent_connectors/save_conversation_state/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_order_status']['GET']       = 'api/Sk_Meta_agent_connectors/get_order_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_order_status']['POST']      = 'api/Sk_Meta_agent_connectors/get_order_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_delivery_status']['GET']    = 'api/Sk_Meta_agent_connectors/get_delivery_status/$1';
$route['shopkart-api/meta-agent/connectors/(:any)/get_delivery_status']['POST']   = 'api/Sk_Meta_agent_connectors/get_delivery_status/$1';
// Non-prefixed meta-agent/connectors tool aliases
$route['meta-agent/connectors/(:any)/(:any)']['GET']                                = 'api/Sk_Meta_agent_connectors/$2/$1';
$route['meta-agent/connectors/(:any)/(:any)']['POST']                               = 'api/Sk_Meta_agent_connectors/$2/$1';
// Promo
$route['shopkart-api/apply-coupon']['POST'] = 'api/Sk_Promo/apply';
// Payment
$route['shopkart-api/payment/create-order']['POST'] = 'api/Sk_Payment/create_order';
$route['shopkart-api/payment/verify']['POST'] = 'api/Sk_Payment/verify';
$route['shopkart-api/payment/order-status']['GET'] = 'api/Sk_Payment/order_payment_status';
$route['shopkart-api/payment/razorpay-return']['GET'] = 'api/Sk_Payment/razorpay_return';
$route['shopkart-api/payment/razorpay-return']['HEAD'] = 'api/Sk_Payment/razorpay_return';
$route['shopkart-api/payment/razorpay-return']['POST'] = 'api/Sk_Payment/razorpay_return';
$route['shopkart-api/payment/razorpay-webhook']['POST'] = 'api/Sk_Payment/razorpay_webhook';
// User profile
$route['shopkart-api/user/profile']['GET'] = 'api/Sk_User/profile';
$route['shopkart-api/user/profile']['PUT'] = 'api/Sk_User/update_profile';
$route['shopkart-api/user/dashboard']['GET']              = 'api/Sk_User/dashboard';
$route['shopkart-api/user/change-password']['POST']       = 'api/Sk_User/change_password';
$route['shopkart-api/user/addresses']['GET']              = 'api/Sk_User/addresses';
$route['shopkart-api/user/addresses']['POST']             = 'api/Sk_User/save_address';
$route['shopkart-api/user/addresses/(:num)']['DELETE']    = 'api/Sk_User/delete_address/$1';
$route['shopkart-api/payment/toyyibpay-return']['GET']      = 'api/Sk_Payment/toyyibpay_return';
$route['shopkart-api/payment/toyyibpay-callback']['POST']   = 'api/Sk_Payment/toyyibpay_callback';
$route['shopkart-api/payment/toyyibpay-callback']['GET']    = 'api/Sk_Payment/toyyibpay_callback';
// Newsletter
$route['shopkart-api/newsletter']['POST'] = 'api/Sk_User/newsletter';
// Testimonials (public)
$route['shopkart-api/testimonials']['GET'] = 'api/Sk_Testimonial/index';
// Reviews (public)
$route['shopkart-api/product/(:num)/reviews/eligibility']['GET'] = 'api/Sk_Review/eligibility/$1';
$route['shopkart-api/product/(:num)/reviews']['GET'] = 'api/Sk_Review/get_by_product/$1';
$route['shopkart-api/reviews']['POST']                = 'api/Sk_Review/store';
// Public site settings
$route['shopkart-api/site-settings']['GET'] = 'api/Sk_Settings/index';
$route['shopkart-api/seo/page/(:any)']['GET'] = 'api/Sk_Seo/page/$1';
$route['shopkart-api/seo']['GET'] = 'api/Sk_Seo/page';
$route['shopkart-api/seo/global']['GET'] = 'api/Sk_Seo/global_config';
// Contact form (mobile + web)
$route['shopkart-api/contact']['POST'] = 'api/Sk_Contact/store';
$route['shopkart-api/contact']['GET']  = 'api/Sk_Contact/index';
$route['shopkart-api/contact/(:num)']['GET'] = 'api/Sk_Contact/show/$1';
// Blogs (public)
$route['shopkart-api/blogs']['GET']          = 'api/Sk_Blog/index';
$route['shopkart-api/blog/(:any)']['GET']    = 'api/Sk_Blog/show/$1';


// v1 eCommerce API routes
$route['api/v1/auth/register']['post'] = 'api/v1/Auth/register';
$route['api/v1/auth/login']['post'] = 'api/v1/Auth/login';
$route['api/v1/auth/forgot-password']['post'] = 'api/v1/Auth/forgot_password';
$route['api/v1/products']['get'] = 'api/v1/Product/index';
$route['api/v1/products']['post'] = 'api/v1/Product/create';
$route['api/v1/search']['get'] = 'api/v1/Product/index';
$route['api/v1/user/profile']['get'] = 'api/v1/User/profile';
$route['api/v1/user/addresses']['get'] = 'api/v1/User/addresses';
$route['api/v1/user/addresses']['post'] = 'api/v1/User/addresses';
$route['api/v1/user/wishlist']['get'] = 'api/v1/User/wishlist';
$route['api/v1/user/wishlist']['post'] = 'api/v1/User/wishlist';
$route['api/v1/cart/items']['get'] = 'api/v1/Cart/items';
$route['api/v1/cart/items']['post'] = 'api/v1/Cart/items';
$route['api/v1/cart/merge-guest']['post'] = 'api/v1/Cart/merge_guest';
$route['api/v1/orders']['post'] = 'api/v1/Order/place';
$route['api/v1/orders/(:num)']['get'] = 'api/v1/Order/summary/$1';
$route['api/v1/orders/(:num)/status']['patch'] = 'api/v1/Order/update_status/$1';
$route['api/v1/payments/razorpay/order/(:num)']['post'] = 'api/v1/Payment/razorpay_order/$1';
$route['api/v1/payments/cod/(:num)']['post'] = 'api/v1/Payment/cod/$1';
$route['api/v1/payments/razorpay/webhook']['post'] = 'api/v1/Payment/webhook_razorpay';
$route['api/v1/shipping/quote']['get'] = 'api/v1/Ops/shipping_quote';
$route['api/v1/reviews']['get'] = 'api/v1/Ops/review';
$route['api/v1/reviews']['post'] = 'api/v1/Ops/review';
$route['api/v1/coupons/apply']['post'] = 'api/v1/Ops/coupon_apply';
$route['api/v1/notifications/order-email']['post'] = 'api/v1/Ops/notify_order_email';
$route['api/v1/admin/dashboard']['get'] = 'api/v1/Ops/admin_dashboard';
$route['api/v1/admin/users']['get'] = 'api/v1/Ops/admin_dashboard';
$route['api/v1/admin/products']['get'] = 'api/v1/Product/index';
$route['api/v1/admin/orders']['get'] = 'api/v1/Ops/admin_dashboard';
$route['api/v1/admin/banners']['get'] = 'api/v1/Ops/admin_dashboard';
$route['api/v1/admin/offers']['get'] = 'api/v1/Ops/admin_dashboard';
$route['api/v1/admin/coupons']['get'] = 'api/v1/Ops/admin_dashboard';
$route['api/v1/analytics/reports']['get'] = 'api/v1/Ops/analytics_reports';

// Mirror shopkart admin routes under /admin (clean admin URLs)
$admin_route_aliases = [];
foreach ($route as $pattern => $target) {
    if (strpos($pattern, 'shopkart') === 0) {
        $admin_pattern = 'admin' . substr($pattern, 8);
        if (!isset($route[$admin_pattern])) {
            $admin_route_aliases[$admin_pattern] = $target;
        }
    }
}
$route = array_merge($route, $admin_route_aliases);

// Multi-Tenant AI Voice Agent (Exotel + CodeIgniter)
$route['admin/voice-ai']                 = 'admin/Voice_ai/index';
$route['admin/voice-ai/save-agent']      = 'admin/Voice_ai/save_agent';
$route['admin/voice-ai/save-number']     = 'admin/Voice_ai/save_number';
$route['admin/voice-ai/call/(:num)']     = 'admin/Voice_ai/call_detail/$1';
$route['api/voice/incoming']             = 'api/Voice_webhook/incoming';
$route['api/voice/turn']                 = 'api/Voice_webhook/turn';
$route['api/voice/turn/(:any)']          = 'api/Voice_webhook/turn/$1';
$route['api/voice/status']               = 'api/Voice_webhook/status';
$route['cron/voice-ai/summarize']        = 'cron/Voice_ai_cron/summarize_calls';
$route['admin/voice-ai/hold/(:num)']         = 'admin/Voice_ai/hold_call/$1';
$route['admin/voice-ai/forward/(:num)']      = 'admin/Voice_ai/forward_call/$1';
$route['admin/voice-ai/assign-missed/(:num)']= 'admin/Voice_ai/assign_missed/$1';
$route['admin/call-centre']                    = 'admin/Call_centre/index';
$route['admin/call-centre/save-department']    = 'admin/Call_centre/save_department';
$route['admin/call-centre/save-employee']      = 'admin/Call_centre/save_employee';
$route['admin/call-centre/schedule-callback']  = 'admin/Call_centre/schedule_callback';
$route['admin/call-centre/supervisor/(:num)']  = 'admin/Call_centre/supervisor_action/$1';

// Marketing Hub (tenant/number scoped; writes require POST and CSRF).
$route['admin/marketing-hub'] = 'admin/Marketing_hub/index';
$route['admin/marketing-hub/action']['POST'] = 'admin/Marketing_hub/action';
$route['admin/marketing-hub/simulate']['POST'] = 'admin/Marketing_hub/simulate';
$route['cron/marketing-journeys'] = 'cron/Marketing_journeys/run';

/* Scoped, opt-in external template API. The controller checks verb and TLS independently. */
$route['api/v1/whatsapp/templates']['GET']='api/Sk_External_whatsapp/templates';
$route['api/v1/whatsapp/templates/(:any)']['GET']='api/Sk_External_whatsapp/templates/$1';
$route['api/v1/whatsapp/media']['POST']='api/Sk_External_whatsapp/upload';
$route['api/v1/whatsapp/messages/template']['POST']='api/Sk_External_whatsapp/send';
$route['api/v1/whatsapp/messages/(:any)']['GET']='api/Sk_External_whatsapp/message/$1';
$route['api/v1/whatsapp/campaigns']['GET']='api/Sk_External_whatsapp/campaigns';
$route['api/v1/whatsapp/campaigns/(:any)/messages']['GET']='api/Sk_External_whatsapp/campaign_messages/$1';
$route['admin/api-integrations']='admin/Api_integrations/index';
$route['admin/api-integrations/action']['POST']='admin/Api_integrations/action';
$route['cron/external-wa']='cron/External_wa/run';

$route['admin/api-reports']['GET']='admin/Api_reports/index';
$route['admin/api-reports/validate']['POST']='admin/Api_reports/validate';
