<?php

use App\Http\Controllers\SuperAdmin\AnnouncementController;
use App\Http\Controllers\SuperAdmin\AddonController;
use App\Http\Controllers\SuperAdmin\AuthController;
use App\Http\Controllers\SuperAdmin\BlogController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\IndustryController;
use App\Http\Controllers\SuperAdmin\InvoiceController;
use App\Http\Controllers\SuperAdmin\ModuleController;
use App\Http\Controllers\SuperAdmin\OrganizationController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\PlatformSettingsController;
use App\Http\Controllers\SuperAdmin\ProfileController;
use App\Http\Controllers\SuperAdmin\SignupAutomationController;
use App\Http\Controllers\SuperAdmin\SupportController;
use App\Http\Controllers\SuperAdmin\SystemLogController;
use App\Http\Controllers\SuperAdmin\WebsiteCustomerStoryController;
use App\Http\Controllers\SuperAdmin\WhatsappAutomationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Super Admin Routes
|--------------------------------------------------------------------------
| These routes use the 'super_admin' guard
| Prefix: /super-admin (set in bootstrap/app.php)
|--------------------------------------------------------------------------
*/

// Auth — use guest:super_admin (NOT just 'guest' which defaults to web guard)
Route::middleware('guest:super_admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('super.login');
    Route::post('/login', [AuthController::class, 'login'])->name('super.login.post');
});

// Protected — use super.admin middleware
Route::middleware('super.admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('super.logout');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('super.profile.edit');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('super.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('super.profile.password');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('super.dashboard');

    // Organizations
    Route::get('/organizations', [OrganizationController::class, 'index'])->name('super.organizations.index');
    Route::get('/modules', [ModuleController::class, 'index'])->name('super.modules.index');
    Route::patch('/modules/{module}', [ModuleController::class, 'toggle'])->name('super.modules.toggle');
    Route::get('/organizations/create', [OrganizationController::class, 'create'])->name('super.organizations.create');
    Route::post('/organizations', [OrganizationController::class, 'store'])->name('super.organizations.store');
    Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->name('super.organizations.show');
    Route::get('/organizations/{organization}/business', [OrganizationController::class, 'business'])->name('super.organizations.business');
    Route::put('/organizations/{organization}/business/industry', [OrganizationController::class, 'updateBusinessIndustry'])->name('super.organizations.business.industry');
    Route::put('/organizations/{organization}/business/fields', [OrganizationController::class, 'updateBusinessFields'])->name('super.organizations.business.fields');
    Route::put('/organizations/{organization}/business/vocabulary', [OrganizationController::class, 'updateBusinessVocabulary'])->name('super.organizations.business.vocabulary');
    Route::put('/organizations/{organization}/business/signals', [OrganizationController::class, 'updateBusinessSignals'])->name('super.organizations.business.signals');
    Route::post('/organizations/{organization}/business/signals', [OrganizationController::class, 'addBusinessSignal'])->name('super.organizations.business.signals.store');
    Route::delete('/organizations/{organization}/business/signals/{rule}', [OrganizationController::class, 'removeBusinessSignal'])->name('super.organizations.business.signals.destroy');
    Route::post('/organizations/{organization}/business/apply-preset', [OrganizationController::class, 'applyBusinessPreset'])->name('super.organizations.business.apply-preset');
    Route::patch('/organizations/{organization}/toggle', [OrganizationController::class, 'toggleStatus'])->name('super.organizations.toggle');
    Route::patch('/organizations/{organization}/plan', [OrganizationController::class, 'changePlan'])->name('super.organizations.change-plan');
    Route::patch('/organizations/{organization}/addons/{addon}', [OrganizationController::class, 'toggleAddon'])->name('super.organizations.toggle-addon');
    Route::patch('/organizations/{organization}/modules/{module}', [OrganizationController::class, 'toggleModule'])->name('super.organizations.toggle-module');
    Route::post('/organizations/{organization}/impersonate', [OrganizationController::class, 'impersonate'])->name('super.organizations.impersonate');
    Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])->name('super.organizations.destroy');
    Route::get('/stop-impersonate', [OrganizationController::class, 'stopImpersonate'])->name('super.stop-impersonate');

    // Plans (limits, pricing, allowed integrations)
    Route::get('/plans', [PlanController::class, 'index'])->name('super.plans.index');
    Route::get('/plans/create', [PlanController::class, 'create'])->name('super.plans.create');
    Route::post('/plans', [PlanController::class, 'store'])->name('super.plans.store');
    Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('super.plans.edit');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('super.plans.update');
    Route::patch('/plans/{plan}/trial', [PlanController::class, 'toggleTrial'])->name('super.plans.toggle-trial');
    Route::patch('/plans/{plan}/toggle', [PlanController::class, 'toggle'])->name('super.plans.toggle');
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('super.plans.destroy');

    // Add-ons marketplace catalogue (what customers can buy on top of any plan)
    Route::get('/addons', [AddonController::class, 'index'])->name('super.addons.index');
    Route::get('/addons/create', [AddonController::class, 'create'])->name('super.addons.create');
    Route::post('/addons', [AddonController::class, 'store'])->name('super.addons.store');
    Route::get('/addons/{addon}/edit', [AddonController::class, 'edit'])->name('super.addons.edit');
    Route::put('/addons/{addon}', [AddonController::class, 'update'])->name('super.addons.update');
    Route::patch('/addons/{addon}/toggle', [AddonController::class, 'toggle'])->name('super.addons.toggle');
    Route::delete('/addons/{addon}', [AddonController::class, 'destroy'])->name('super.addons.destroy');

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('super.invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('super.invoices.show');
    Route::get('/invoices/{invoice}/download', [InvoiceController::class, 'download'])->name('super.invoices.download');

    // Public website client logos, quotes and video testimonials
    Route::get('/website-stories', [WebsiteCustomerStoryController::class, 'index'])->name('super.website-stories.index');
    Route::get('/website-stories/create', [WebsiteCustomerStoryController::class, 'create'])->name('super.website-stories.create');
    Route::post('/website-stories', [WebsiteCustomerStoryController::class, 'store'])->name('super.website-stories.store');
    Route::get('/website-stories/{story}/edit', [WebsiteCustomerStoryController::class, 'edit'])->name('super.website-stories.edit');
    Route::put('/website-stories/{story}', [WebsiteCustomerStoryController::class, 'update'])->name('super.website-stories.update');
    Route::patch('/website-stories/{story}/toggle', [WebsiteCustomerStoryController::class, 'toggle'])->name('super.website-stories.toggle');
    Route::delete('/website-stories/{story}', [WebsiteCustomerStoryController::class, 'destroy'])->name('super.website-stories.destroy');

    // Blog
    Route::get('/blog', [BlogController::class, 'index'])->name('super.blog.index');
    Route::get('/blog/create', [BlogController::class, 'create'])->name('super.blog.create');
    Route::post('/blog', [BlogController::class, 'store'])->name('super.blog.store');
    Route::get('/blog/{post}/edit', [BlogController::class, 'edit'])->name('super.blog.edit');
    Route::put('/blog/{post}', [BlogController::class, 'update'])->name('super.blog.update');
    Route::delete('/blog/{post}', [BlogController::class, 'destroy'])->name('super.blog.destroy');
    Route::get('/blog/categories', [BlogController::class, 'categories'])->name('super.blog.categories');
    Route::post('/blog/categories', [BlogController::class, 'storeCategory'])->name('super.blog.store-category');
    Route::delete('/blog/categories/{category}', [BlogController::class, 'destroyCategory'])->name('super.blog.destroy-category');

    // Support
    Route::get('/support', [SupportController::class, 'index'])->name('super.support.index');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('super.support.show');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('super.support.reply');
    Route::patch('/support/{ticket}/status', [SupportController::class, 'updateStatus'])->name('super.support.update-status');
    Route::patch('/support/{ticket}/assign', [SupportController::class, 'assignAdmin'])->name('super.support.assign');

    // Signup-journey WhatsApp automations
    Route::get('/signup-automations', [SignupAutomationController::class, 'index'])->name('super.signup-automations.index');
    Route::get('/signup-automations/create', [SignupAutomationController::class, 'create'])->name('super.signup-automations.create');
    Route::post('/signup-automations', [SignupAutomationController::class, 'store'])->name('super.signup-automations.store');
    Route::get('/signup-automations/{signupAutomation}/edit', [SignupAutomationController::class, 'edit'])->name('super.signup-automations.edit');
    Route::put('/signup-automations/{signupAutomation}', [SignupAutomationController::class, 'update'])->name('super.signup-automations.update');
    Route::patch('/signup-automations/{signupAutomation}/toggle', [SignupAutomationController::class, 'toggle'])->name('super.signup-automations.toggle');
    Route::delete('/signup-automations/{signupAutomation}', [SignupAutomationController::class, 'destroy'])->name('super.signup-automations.destroy');
    Route::post('/signup-automations/{signupAutomation}/test', [SignupAutomationController::class, 'test'])->name('super.signup-automations.test');

    // Platform settings: the Meta app behind WhatsApp, lead sync and ads management
    // Industries & fields: platform-wide defaults per industry (wording, lead fields, intent signals)
    Route::get('/industries', [IndustryController::class, 'index'])->name('super.industries.index');
    Route::get('/industries/{industry}/edit', [IndustryController::class, 'edit'])->name('super.industries.edit');
    Route::put('/industries/{industry}', [IndustryController::class, 'update'])->name('super.industries.update');
    Route::post('/industries/{industry}/reset', [IndustryController::class, 'reset'])->name('super.industries.reset');

    Route::get('/platform-settings', [PlatformSettingsController::class, 'index'])->name('super.platform-settings.index');
    Route::post('/platform-settings/meta', [PlatformSettingsController::class, 'updateMeta'])->name('super.platform-settings.update-meta');
    Route::post('/platform-settings/meta/test', [PlatformSettingsController::class, 'testMeta'])->name('super.platform-settings.test-meta');
    Route::post('/platform-settings/ai', [PlatformSettingsController::class, 'updateAi'])->name('super.platform-settings.update-ai');
    Route::post('/platform-settings/ai/test', [PlatformSettingsController::class, 'testAi'])->name('super.platform-settings.test-ai');

    // WhatsApp Automation (templates, pricing, org wallets)
    Route::get('/whatsapp-automation', [WhatsappAutomationController::class, 'index'])->name('super.whatsapp-automation.index');
    Route::post('/whatsapp-automation/settings', [WhatsappAutomationController::class, 'updateSettings'])->name('super.whatsapp-automation.update-settings');
    Route::post('/whatsapp-automation/regenerate-webhook-secret', [WhatsappAutomationController::class, 'regenerateWebhookSecret'])->name('super.whatsapp-automation.regenerate-webhook-secret');
    Route::post('/whatsapp-automation/sync-templates', [WhatsappAutomationController::class, 'syncTemplates'])->name('super.whatsapp-automation.sync-templates');
    Route::patch('/whatsapp-automation/templates/{template}/toggle', [WhatsappAutomationController::class, 'toggleTemplate'])->name('super.whatsapp-automation.toggle-template');
    Route::patch('/whatsapp-automation/templates/{template}', [WhatsappAutomationController::class, 'updateTemplateLabel'])->name('super.whatsapp-automation.update-template');
    Route::post('/whatsapp-automation/wallet/adjust', [WhatsappAutomationController::class, 'adjustWallet'])->name('super.whatsapp-automation.adjust-wallet');
    Route::post('/whatsapp-automation/ai-wallet/adjust', [WhatsappAutomationController::class, 'adjustAiWallet'])->name('super.whatsapp-automation.adjust-ai-wallet');

    // Announcements
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('super.announcements.index');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('super.announcements.store');
    Route::patch('/announcements/{announcement}/toggle', [AnnouncementController::class, 'toggleStatus'])->name('super.announcements.toggle');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('super.announcements.destroy');

    // Logs
    Route::get('/logs', [SystemLogController::class, 'index'])->name('super.logs.index');
});