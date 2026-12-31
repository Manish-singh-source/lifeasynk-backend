<?php

namespace App\Http\Controllers;

use OpenApi\Annotations as OA;

/**
 * OpenAPI catalogue for the contract routes implemented by ApiDomainController.
 * The methods are documentation-only; runtime routes remain in routes/api.php.
 */
final class ApiDocumentationController extends Controller
{
    /** @OA\Post(path="/auth/verify-email", tags={"Customer auth"}, security={{"bearer":{}}}, @OA\Response(response=204, description="Email verified")) */
    public function verifyEmail(): void {}
    /** @OA\Get(path="/account", tags={"Customer account"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Signed-in account")) */
    public function account(): void {}
    /** @OA\Get(path="/plan", tags={"Customer billing"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Current plan, limits and modules")) */
    public function currentPlan(): void {}
    /** @OA\Get(path="/plans", tags={"Customer billing"}, @OA\Response(response=200, description="Plans currently on sale")) */
    public function plans(): void {}
    /** @OA\Get(path="/billing/quote", tags={"Customer billing"}, security={{"bearer":{}}}, @OA\Parameter(name="plan", in="query", required=true, @OA\Schema(type="string")), @OA\Parameter(name="cycle", in="query", required=true, @OA\Schema(type="string", enum={"monthly","yearly"})), @OA\Response(response=200, description="Plan change quote")) */
    public function quote(): void {}
    /** @OA\Post(path="/billing/checkout", tags={"Customer billing"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Checkout started")) */
    public function checkout(): void {}
    /** @OA\Post(path="/billing/change", tags={"Customer billing"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=204, description="Plan change scheduled")) */
    public function changePlan(): void {}
    /** @OA\Post(path="/billing/cancel", tags={"Customer billing"}, security={{"bearer":{}}}, @OA\Response(response=204, description="Cancellation scheduled")) */
    public function cancelPlan(): void {}
    /** @OA\Get(path="/billing/invoices", tags={"Customer billing"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Paged invoices")) */
    public function invoices(): void {}
    /** @OA\Get(path="/tasks", tags={"Tasks"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Paged tasks")) */
    public function taskList(): void {}
    /** @OA\Post(path="/tasks", tags={"Tasks"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=201, description="Task created")) */
    public function createTask(): void {}
    /** @OA\Put(path="/tasks/{id}", tags={"Tasks"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(@OA\JsonContent(type="object")), @OA\Response(response=200, description="Task updated")) */
    public function updateTask(): void {}
    /** @OA\Delete(path="/tasks/{id}", tags={"Tasks"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\Response(response=204, description="Task deleted")) */
    public function deleteTask(): void {}
    /** @OA\Get(path="/medicines", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Paged medicines")) */
    public function medicineList(): void {}
    /** @OA\Post(path="/medicines", tags={"Medicines"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=201, description="Medicine created")) */
    public function createMedicine(): void {}
    /** @OA\Put(path="/medicines/{id}", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Medicine updated")) */
    public function updateMedicine(): void {}
    /** @OA\Delete(path="/medicines/{id}", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\Response(response=204, description="Medicine deleted")) */
    public function deleteMedicine(): void {}
    /** @OA\Get(path="/medicines/doses", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Today doses")) */
    public function todayDoses(): void {}
    /** @OA\Get(path="/medicines/{id}/doses", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\Response(response=200, description="Fourteen-day dose history")) */
    public function doseHistory(): void {}
    /** @OA\Post(path="/medicines/{id}/logs", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Dose status saved")) */
    public function logDose(): void {}
    /** @OA\Post(path="/medicines/{id}/refill", tags={"Medicines"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Medicine stock updated")) */
    public function refill(): void {}
    /** @OA\Post(path="/admin/auth/verify", tags={"Admin auth"}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Admin signed in")) */
    public function adminVerify(): void {}
    /** @OA\Post(path="/admin/auth/forgot-password", tags={"Admin auth"}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=204, description="Reset email requested")) */
    public function adminForgotPassword(): void {}
    /** @OA\Post(path="/admin/auth/reset-password", tags={"Admin auth"}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=204, description="Password reset")) */
    public function adminResetPassword(): void {}
    /** @OA\Post(path="/admin/users/{id}/emails", tags={"Admin users"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=204, description="Email requested")) */
    public function adminUserEmail(): void {}
    /** @OA\Delete(path="/admin/users/{id}", tags={"Admin users"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Customer marked for deletion")) */
    public function adminDeleteUser(): void {}
    /** @OA\Get(path="/admin/support-requests", tags={"Admin support"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Paged support requests")) */
    public function supportList(): void {}
    /** @OA\Get(path="/admin/support-requests/{id}", tags={"Admin support"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\Response(response=200, description="Support request details")) */
    public function supportShow(): void {}
    /** @OA\Post(path="/admin/support-requests/{id}/replies", tags={"Admin support"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Reply added")) */
    public function supportReply(): void {}
    /** @OA\Put(path="/admin/support-requests/{id}/status", tags={"Admin support"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Support status updated")) */
    public function supportStatus(): void {}
    /** @OA\Get(path="/admin/account-plans", tags={"Admin plans"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Paged customer plans")) */
    public function customerPlans(): void {}
    /** @OA\Post(path="/admin/account-plans/{id}/extend-trial", tags={"Admin plans"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Trial extended")) */
    public function extendTrial(): void {}
    /** @OA\Get(path="/admin/payments", tags={"Admin payments"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Paged payments")) */
    public function paymentList(): void {}
    /** @OA\Get(path="/admin/payments/{id}", tags={"Admin payments"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\Response(response=200, description="Payment details")) */
    public function paymentShow(): void {}
    /** @OA\Post(path="/admin/payments/{id}/refund", tags={"Admin payments"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Refund recorded")) */
    public function refund(): void {}
    /** @OA\Get(path="/admin/plans", tags={"Admin plans"}, security={{"bearer":{}}}, @OA\Response(response=200, description="All plans")) */
    public function planList(): void {}
    /** @OA\Post(path="/admin/plans", tags={"Admin plans"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Plan created or updated")) */
    public function savePlan(): void {}
    /** @OA\Get(path="/admin/coupons", tags={"Admin coupons"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Coupons")) */
    public function couponList(): void {}
    /** @OA\Post(path="/admin/coupons", tags={"Admin coupons"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=201, description="Coupon created")) */
    public function createCoupon(): void {}
    /** @OA\Put(path="/admin/coupons/{id}/end", tags={"Admin coupons"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Coupon ended")) */
    public function endCoupon(): void {}
    /** @OA\Get(path="/admin/reports/income", tags={"Admin reports"}, security={{"bearer":{}}}, @OA\Parameter(name="months", in="query", @OA\Schema(type="integer", minimum=1, maximum=24, default=12)), @OA\Response(response=200, description="Monthly business report")) */
    public function incomeReport(): void {}
    /** @OA\Get(path="/admin/announcements", tags={"Admin announcements"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Announcements")) */
    public function announcementList(): void {}
    /** @OA\Get(path="/admin/announcements/audiences", tags={"Admin announcements"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Announcement audiences")) */
    public function announcementAudiences(): void {}
    /** @OA\Post(path="/admin/announcements", tags={"Admin announcements"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=201, description="Announcement sent")) */
    public function createAnnouncement(): void {}
    /** @OA\Get(path="/admin/master-lists", tags={"Admin settings"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Master list items")) */
    public function masterList(): void {}
    /** @OA\Post(path="/admin/master-lists", tags={"Admin settings"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=201, description="Master list item created")) */
    public function createMasterListItem(): void {}
    /** @OA\Put(path="/admin/master-lists/{id}", tags={"Admin settings"}, security={{"bearer":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Master list item updated")) */
    public function updateMasterListItem(): void {}
    /** @OA\Get(path="/admin/settings", tags={"Admin settings"}, security={{"bearer":{}}}, @OA\Response(response=200, description="Application settings")) */
    public function settings(): void {}
    /** @OA\Put(path="/admin/settings/modules/{no}", tags={"Admin settings"}, security={{"bearer":{}}}, @OA\Parameter(name="no", in="path", required=true, @OA\Schema(type="integer")), @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Module setting updated")) */
    public function moduleSetting(): void {}
    /** @OA\Put(path="/admin/settings/min-version", tags={"Admin settings"}, security={{"bearer":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(type="object")), @OA\Response(response=200, description="Minimum version updated")) */
    public function minVersion(): void {}
    /** @OA\Get(path="/admin/health", tags={"Admin system"}, security={{"bearer":{}}}, @OA\Response(response=200, description="System health")) */
    public function health(): void {}
}
