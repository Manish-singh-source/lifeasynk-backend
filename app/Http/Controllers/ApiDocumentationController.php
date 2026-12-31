<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

/**
 * The OpenAPI list of every route in routes/api.php. These methods only carry documentation.
 */
final class ApiDocumentationController extends Controller
{
    #[OA\Get(path: '/account', tags: ['account'], summary: 'Show', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAccount(): void {}

    #[OA\Put(path: '/account', tags: ['account'], summary: 'Update', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['name' => 'Asha Rao', 'phone' => '9000012345'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAccount(): void {}

    #[OA\Delete(path: '/account', tags: ['account'], summary: 'Destroy', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['currentPassword' => 'example-pass-1'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteAccount(): void {}

    #[OA\Get(path: '/account/devices', tags: ['account'], summary: 'Devices', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAccountDevices(): void {}

    #[OA\Delete(path: '/account/devices', tags: ['account'], summary: 'Sign out others', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteAccountDevices(): void {}

    #[OA\Delete(path: '/account/devices/{id}', tags: ['account'], summary: 'Sign out device', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteAccountDevicesId(): void {}

    #[OA\Put(path: '/account/email', tags: ['account'], summary: 'Change email', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['email' => 'new@example.com', 'currentPassword' => 'example-pass-1'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAccountEmail(): void {}

    #[OA\Delete(path: '/account/email', tags: ['account'], summary: 'Cancel email change', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteAccountEmail(): void {}

    #[OA\Post(path: '/account/export', tags: ['account'], summary: 'Export', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAccountExport(): void {}

    #[OA\Post(path: '/account/keep', tags: ['account'], summary: 'Keep', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAccountKeep(): void {}

    #[OA\Put(path: '/account/password', tags: ['account'], summary: 'Change password', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['currentPassword' => 'example-pass-1', 'password' => 'example-pass-12'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAccountPassword(): void {}

    #[OA\Put(path: '/account/quiet-hours', tags: ['account'], summary: 'Quiet hours', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['from' => '23:00', 'to' => '06:00'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAccountQuietHours(): void {}

    #[OA\Get(path: '/admin/account-plans', tags: ['Admin: account plans'], summary: 'Customers', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminAccountPlans(): void {}

    #[OA\Post(path: '/admin/account-plans/{id}/extend-trial', tags: ['Admin: account plans'], summary: 'Extend trial', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['days' => 5, 'reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAccountPlansIdExtendTrial(): void {}

    #[OA\Get(path: '/admin/announcements', tags: ['Admin: announcements'], summary: 'Announcements', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminAnnouncements(): void {}

    #[OA\Post(path: '/admin/announcements', tags: ['Admin: announcements'], summary: 'Announce', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['title' => 'Hello', 'message' => 'News', 'planId' => null])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAnnouncements(): void {}

    #[OA\Get(path: '/admin/announcements/audiences', tags: ['Admin: announcements'], summary: 'Audiences', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminAnnouncementsAudiences(): void {}

    #[OA\Get(path: '/admin/audit-logs', tags: ['Admin: audit logs'], summary: 'Audit logs', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminAuditLogs(): void {}

    #[OA\Post(path: '/admin/auth/forgot-password', tags: ['Admin: auth'], summary: 'Forgot password', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['email' => 'admin@example.com'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAuthForgotPassword(): void {}

    #[OA\Post(path: '/admin/auth/login', tags: ['Admin: auth'], summary: 'Login', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['email' => 'admin@example.com', 'password' => 'example-pass-1'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAuthLogin(): void {}

    #[OA\Post(path: '/admin/auth/logout', tags: ['Admin: auth'], summary: 'Logout', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAuthLogout(): void {}

    #[OA\Get(path: '/admin/auth/me', tags: ['Admin: auth'], summary: 'Me', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminAuthMe(): void {}

    #[OA\Post(path: '/admin/auth/reset-password', tags: ['Admin: auth'], summary: 'Reset password', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['token' => 'token-from-email', 'password' => 'example-pass-1'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAuthResetPassword(): void {}

    #[OA\Post(path: '/admin/auth/verify', tags: ['Admin: auth'], summary: 'Verify', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['challengeId' => 'id-from-login', 'code' => '123456'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminAuthVerify(): void {}

    #[OA\Get(path: '/admin/coupons', tags: ['Admin: coupons'], summary: 'Coupons', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminCoupons(): void {}

    #[OA\Post(path: '/admin/coupons', tags: ['Admin: coupons'], summary: 'Store coupon', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['code' => 'NEW10', 'kind' => 'percent', 'value' => 10, 'useLimit' => 100, 'endsAt' => '2027-03-31T18:29:00.000Z'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminCoupons(): void {}

    #[OA\Put(path: '/admin/coupons/{id}/end', tags: ['Admin: coupons'], summary: 'End coupon', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAdminCouponsIdEnd(): void {}

    #[OA\Get(path: '/admin/health', tags: ['Admin: health'], summary: 'Health', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminHealth(): void {}

    #[OA\Get(path: '/admin/master-lists', tags: ['Admin: master lists'], summary: 'Master lists', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminMasterLists(): void {}

    #[OA\Post(path: '/admin/master-lists', tags: ['Admin: master lists'], summary: 'Add item', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['kind' => 'exercises', 'name' => 'Cycling'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminMasterLists(): void {}

    #[OA\Put(path: '/admin/master-lists/{id}', tags: ['Admin: master lists'], summary: 'Update item', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['hidden' => true])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAdminMasterListsId(): void {}

    #[OA\Get(path: '/admin/overview', tags: ['Admin: overview'], summary: 'Overview', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminOverview(): void {}

    #[OA\Get(path: '/admin/payments', tags: ['Admin: payments'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminPayments(): void {}

    #[OA\Get(path: '/admin/payments/{id}', tags: ['Admin: payments'], summary: 'Show', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminPaymentsId(): void {}

    #[OA\Post(path: '/admin/payments/{id}/refund', tags: ['Admin: payments'], summary: 'Refund', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['amountPaise' => 100, 'reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminPaymentsIdRefund(): void {}

    #[OA\Get(path: '/admin/plans', tags: ['Admin: plans'], summary: 'Index', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminPlans(): void {}

    #[OA\Post(path: '/admin/plans', tags: ['Admin: plans'], summary: 'Save', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['name' => 'Plus', 'monthlyPaise' => 9900, 'yearlyPaise' => 99000, 'modules' => [12, 15], 'status' => 'hidden', 'limits' => ['records' => 10, 'familyProfiles' => 1, 'storageGb' => 1, 'phones' => 2, 'aiRequests' => 0], 'reason' => 'New plan'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminPlans(): void {}

    #[OA\Get(path: '/admin/reports/income', tags: ['Admin: reports'], summary: 'Business', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminReportsIncome(): void {}

    #[OA\Get(path: '/admin/settings', tags: ['Admin: settings'], summary: 'Settings', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminSettings(): void {}

    #[OA\Put(path: '/admin/settings/min-version', tags: ['Admin: settings'], summary: 'Min version', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['version' => '1.4.0', 'reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAdminSettingsMinVersion(): void {}

    #[OA\Put(path: '/admin/settings/modules/{no}', tags: ['Admin: settings'], summary: 'Module', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'no', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['enabled' => false, 'reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAdminSettingsModulesNo(): void {}

    #[OA\Get(path: '/admin/support-requests', tags: ['Admin: support requests'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminSupportRequests(): void {}

    #[OA\Get(path: '/admin/support-requests/{id}', tags: ['Admin: support requests'], summary: 'Show', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminSupportRequestsId(): void {}

    #[OA\Post(path: '/admin/support-requests/{id}/replies', tags: ['Admin: support requests'], summary: 'Reply', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['body' => 'Here is our answer'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminSupportRequestsIdReplies(): void {}

    #[OA\Put(path: '/admin/support-requests/{id}/status', tags: ['Admin: support requests'], summary: 'Status', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['status' => 'closed'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAdminSupportRequestsIdStatus(): void {}

    #[OA\Get(path: '/admin/users', tags: ['Admin: users'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminUsers(): void {}

    #[OA\Get(path: '/admin/users/{id}', tags: ['Admin: users'], summary: 'Show', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAdminUsersId(): void {}

    #[OA\Delete(path: '/admin/users/{id}', tags: ['Admin: users'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteAdminUsersId(): void {}

    #[OA\Post(path: '/admin/users/{id}/emails', tags: ['Admin: users'], summary: 'Email', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['type' => 'reset'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAdminUsersIdEmails(): void {}

    #[OA\Put(path: '/admin/users/{id}/status', tags: ['Admin: users'], summary: 'Status', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['status' => 'suspended', 'reason' => 'Why this is done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putAdminUsersIdStatus(): void {}

    #[OA\Get(path: '/announcements', tags: ['announcements'], summary: 'Announcements', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAnnouncements(): void {}

    #[OA\Post(path: '/announcements/seen', tags: ['announcements'], summary: 'Seen announcements', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAnnouncementsSeen(): void {}

    #[OA\Post(path: '/auth/email/resend', tags: ['auth'], summary: 'Resend code', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthEmailResend(): void {}

    #[OA\Post(path: '/auth/email/verify', tags: ['auth'], summary: 'Verify code', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['code' => '123456'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthEmailVerify(): void {}

    #[OA\Post(path: '/auth/forgot-password', tags: ['auth'], summary: 'Forgot password', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['email' => 'asha@example.com'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthForgotPassword(): void {}

    #[OA\Post(path: '/auth/login', tags: ['auth'], summary: 'Login', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['email' => 'asha@example.com', 'password' => 'example-pass-1'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthLogin(): void {}

    #[OA\Post(path: '/auth/logout', tags: ['auth'], summary: 'Logout', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthLogout(): void {}

    #[OA\Get(path: '/auth/me', tags: ['auth'], summary: 'Me', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getAuthMe(): void {}

    #[OA\Post(path: '/auth/register', tags: ['auth'], summary: 'Register', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9000012345', 'password' => 'example-pass-1', 'consent' => true])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthRegister(): void {}

    #[OA\Post(path: '/auth/reset-password', tags: ['auth'], summary: 'Reset password', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['token' => 'token-from-email', 'password' => 'example-pass-1'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthResetPassword(): void {}

    #[OA\Post(path: '/auth/verify-email', tags: ['auth'], summary: 'Verify email', requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['token' => 'token-from-email'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postAuthVerifyEmail(): void {}

    #[OA\Get(path: '/auth/verify-email', tags: ['auth'], summary: 'Open verify link', responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.')])]
    public function getAuthVerifyEmail(): void {}

    #[OA\Post(path: '/billing/cancel', tags: ['billing'], summary: 'Cancel', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postBillingCancel(): void {}

    #[OA\Post(path: '/billing/change', tags: ['billing'], summary: 'Change', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['planId' => 'family', 'cycle' => 'monthly'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postBillingChange(): void {}

    #[OA\Post(path: '/billing/checkout', tags: ['billing'], summary: 'Checkout', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['planId' => 'personal', 'cycle' => 'monthly'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postBillingCheckout(): void {}

    #[OA\Get(path: '/billing/invoices', tags: ['billing'], summary: 'Invoices', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getBillingInvoices(): void {}

    #[OA\Get(path: '/billing/quote', tags: ['billing'], summary: 'Quote', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'plan', in: 'query', required: true, schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'cycle', in: 'query', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getBillingQuote(): void {}

    #[OA\Get(path: '/bills', tags: ['bills'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getBills(): void {}

    #[OA\Post(path: '/bills', tags: ['bills'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'name' => 'Rent', 'amountPaise' => 1500000, 'dueOn' => '2027-01-05', 'repeat' => 'monthly', 'autoPay' => false, 'note' => ''])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postBills(): void {}

    #[OA\Get(path: '/bills/summary', tags: ['bills'], summary: 'Summary', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getBillsSummary(): void {}

    #[OA\Put(path: '/bills/{id}', tags: ['bills'], summary: 'Update', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['name' => 'Rent', 'amountPaise' => 1500000, 'dueOn' => '2027-01-05', 'repeat' => 'monthly', 'autoPay' => false, 'note' => ''])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putBillsId(): void {}

    #[OA\Delete(path: '/bills/{id}', tags: ['bills'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteBillsId(): void {}

    #[OA\Post(path: '/bills/{id}/pay', tags: ['bills'], summary: 'Pay', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['amountPaise' => 1500000, 'paidOn' => '2027-01-05'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postBillsIdPay(): void {}

    #[OA\Post(path: '/bills/{id}/unpay', tags: ['bills'], summary: 'Unpay', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postBillsIdUnpay(): void {}

    #[OA\Get(path: '/calendar', tags: ['calendar'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'from', in: 'query', required: true, schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'to', in: 'query', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getCalendar(): void {}

    #[OA\Get(path: '/loans', tags: ['loans'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getLoans(): void {}

    #[OA\Post(path: '/loans', tags: ['loans'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'name' => 'Car', 'amountPaise' => 72000000, 'ratePercent' => 9, 'months' => 60, 'firstDueOn' => '2027-01-05', 'emiPaise' => null, 'autoPay' => true, 'note' => '', 'emisPaid' => 0])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postLoans(): void {}

    #[OA\Get(path: '/loans/summary', tags: ['loans'], summary: 'Summary', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getLoansSummary(): void {}

    #[OA\Put(path: '/loans/{id}', tags: ['loans'], summary: 'Update', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['name' => 'Car', 'amountPaise' => 72000000, 'ratePercent' => 9, 'months' => 60, 'firstDueOn' => '2027-01-05', 'emiPaise' => null, 'autoPay' => true, 'note' => ''])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putLoansId(): void {}

    #[OA\Delete(path: '/loans/{id}', tags: ['loans'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteLoansId(): void {}

    #[OA\Post(path: '/loans/{id}/correct', tags: ['loans'], summary: 'Correct', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['balancePaise' => 50000000, 'ratePercent' => 8.5, 'emiPaise' => 1500000])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postLoansIdCorrect(): void {}

    #[OA\Post(path: '/loans/{id}/pay', tags: ['loans'], summary: 'Pay', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['no' => 1, 'paidOn' => '2027-01-05'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postLoansIdPay(): void {}

    #[OA\Get(path: '/loans/{id}/schedule', tags: ['loans'], summary: 'Schedule', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getLoansIdSchedule(): void {}

    #[OA\Post(path: '/loans/{id}/unpay', tags: ['loans'], summary: 'Unpay', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['no' => 1])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postLoansIdUnpay(): void {}

    #[OA\Get(path: '/medicines', tags: ['medicines'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getMedicines(): void {}

    #[OA\Post(path: '/medicines', tags: ['medicines'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'name' => 'Metformin', 'amount' => 1, 'unit' => 'tablet', 'note' => '', 'repeat' => 'daily', 'weekdays' => [], 'monthDay' => null, 'times' => ['08:00'], 'stock' => 30])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postMedicines(): void {}

    #[OA\Get(path: '/medicines/doses', tags: ['medicines'], summary: 'Today', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getMedicinesDoses(): void {}

    #[OA\Put(path: '/medicines/{id}', tags: ['medicines'], summary: 'Update', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['name' => 'Metformin', 'amount' => 1, 'unit' => 'tablet', 'note' => '', 'repeat' => 'daily', 'weekdays' => [], 'monthDay' => null, 'times' => ['08:00'], 'stock' => 30])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putMedicinesId(): void {}

    #[OA\Delete(path: '/medicines/{id}', tags: ['medicines'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteMedicinesId(): void {}

    #[OA\Get(path: '/medicines/{id}/doses', tags: ['medicines'], summary: 'History', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getMedicinesIdDoses(): void {}

    #[OA\Post(path: '/medicines/{id}/logs', tags: ['medicines'], summary: 'Log', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['dueAt' => '2027-01-05T02:30:00.000Z', 'status' => 'taken'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postMedicinesIdLogs(): void {}

    #[OA\Post(path: '/medicines/{id}/refill', tags: ['medicines'], summary: 'Refill', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['amount' => 10])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postMedicinesIdRefill(): void {}

    #[OA\Get(path: '/meetings', tags: ['meetings'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getMeetings(): void {}

    #[OA\Post(path: '/meetings', tags: ['meetings'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'title' => 'Review', 'startsAt' => '2027-01-05T10:00:00.000Z', 'endsAt' => '2027-01-05T10:30:00.000Z', 'link' => 'https://meet.example.com/a', 'agenda' => '', 'attendees' => ['Ravi'], 'remindMinutes' => 15])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postMeetings(): void {}

    #[OA\Get(path: '/meetings/overlaps', tags: ['meetings'], summary: 'Overlaps', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'startsAt', in: 'query', required: true, schema: new OA\Schema(type: 'string')), new OA\Parameter(name: 'endsAt', in: 'query', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getMeetingsOverlaps(): void {}

    #[OA\Get(path: '/meetings/{id}', tags: ['meetings'], summary: 'Show', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getMeetingsId(): void {}

    #[OA\Put(path: '/meetings/{id}', tags: ['meetings'], summary: 'Update', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['title' => 'Review', 'startsAt' => '2027-01-05T10:00:00.000Z', 'endsAt' => '2027-01-05T10:30:00.000Z', 'link' => 'https://meet.example.com/a', 'agenda' => '', 'attendees' => ['Ravi'], 'remindMinutes' => 15])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putMeetingsId(): void {}

    #[OA\Delete(path: '/meetings/{id}', tags: ['meetings'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteMeetingsId(): void {}

    #[OA\Put(path: '/meetings/{id}/notes', tags: ['meetings'], summary: 'Notes', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['notes' => 'Agreed'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putMeetingsIdNotes(): void {}

    #[OA\Get(path: '/notifications', tags: ['notifications'], summary: 'Notifications', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getNotifications(): void {}

    #[OA\Get(path: '/notifications/alerts', tags: ['notifications'], summary: 'Alerts', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getNotificationsAlerts(): void {}

    #[OA\Post(path: '/notifications/seen', tags: ['notifications'], summary: 'Seen', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postNotificationsSeen(): void {}

    #[OA\Get(path: '/plan', tags: ['plan'], summary: 'Plan', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getPlan(): void {}

    #[OA\Get(path: '/plans', tags: ['plans'], summary: 'Plans', responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.')])]
    public function getPlans(): void {}

    #[OA\Get(path: '/reminders', tags: ['reminders'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getReminders(): void {}

    #[OA\Post(path: '/reminders', tags: ['reminders'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'title' => 'Call home', 'note' => '', 'category' => 'personal', 'startsOn' => '2027-01-05', 'time' => '18:00', 'repeat' => 'daily', 'every' => 1, 'important' => false])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postReminders(): void {}

    #[OA\Get(path: '/reminders/today', tags: ['reminders'], summary: 'Today', security: [['bearer' => []]], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getRemindersToday(): void {}

    #[OA\Put(path: '/reminders/{id}', tags: ['reminders'], summary: 'Update', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['title' => 'Call home', 'note' => '', 'category' => 'personal', 'startsOn' => '2027-01-05', 'time' => '18:00', 'repeat' => 'daily', 'every' => 1, 'important' => false])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putRemindersId(): void {}

    #[OA\Delete(path: '/reminders/{id}', tags: ['reminders'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteRemindersId(): void {}

    #[OA\Post(path: '/reminders/{id}/logs', tags: ['reminders'], summary: 'Log', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['dueAt' => '2027-01-05T02:30:00.000Z', 'status' => 'done'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postRemindersIdLogs(): void {}

    #[OA\Put(path: '/reminders/{id}/on', tags: ['reminders'], summary: 'Switch', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['on' => false])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putRemindersIdOn(): void {}

    #[OA\Get(path: '/support-requests', tags: ['support requests'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getSupportRequests(): void {}

    #[OA\Post(path: '/support-requests', tags: ['support requests'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'subject' => 'Help', 'message' => 'Please help', 'shared' => []])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postSupportRequests(): void {}

    #[OA\Get(path: '/support-requests/{id}', tags: ['support requests'], summary: 'Show', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getSupportRequestsId(): void {}

    #[OA\Post(path: '/support-requests/{id}/replies', tags: ['support requests'], summary: 'Reply', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['body' => 'Thank you'])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postSupportRequestsIdReplies(): void {}

    #[OA\Get(path: '/tasks', tags: ['tasks'], summary: 'Index', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'perPage', in: 'query', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function getTasks(): void {}

    #[OA\Post(path: '/tasks', tags: ['tasks'], summary: 'Store', security: [['bearer' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['id' => '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89', 'title' => 'Send minutes', 'dueOn' => null, 'meetingId' => null])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function postTasks(): void {}

    #[OA\Put(path: '/tasks/{id}', tags: ['tasks'], summary: 'Update', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(example: ['title' => 'Send minutes', 'done' => true])), responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function putTasksId(): void {}

    #[OA\Delete(path: '/tasks/{id}', tags: ['tasks'], summary: 'Destroy', security: [['bearer' => []]], parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string'))], responses: [new OA\Response(response: 200, description: 'Success. Actions that return nothing answer 204.'), new OA\Response(response: 401, description: 'Not signed in', content: new OA\JsonContent(ref: '#/components/schemas/Error')), new OA\Response(response: 422, description: 'Invalid input', content: new OA\JsonContent(ref: '#/components/schemas/Error'))])]
    public function deleteTasksId(): void {}
}
