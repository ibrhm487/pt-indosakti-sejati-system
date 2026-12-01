<?php

use App\Http\Controllers\ActivityReportController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\LogViewerController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\PersonnelController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BrandContextController;
use App\Http\Controllers\BrandHubController;
use App\Http\Controllers\DapodikController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentReportController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FjpController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\KitchenDocumentationController;
use App\Http\Controllers\KitchenEquipmentController;
use App\Http\Controllers\KitchenReportsController;
use App\Http\Controllers\KitchenScheduleController;
use App\Http\Controllers\NonRegularFjpController;
use App\Http\Controllers\PermitController;
use App\Http\Controllers\PicTeamNoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuarterlyTargetController;
use App\Http\Controllers\QuarterlyTargetRuleController;
use App\Http\Controllers\QuickReportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamReportsController;
use App\Http\Controllers\TeamScheduleController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\Warehouse\InventoryController;
use App\Http\Controllers\Warehouse\MrvController;
use App\Http\Controllers\Warehouse\OmfController;
use App\Http\Controllers\Warehouse\ProductController;
use App\Http\Controllers\Warehouse\StockCardController;
use App\Http\Controllers\Warehouse\StockReceiptController;
use App\Http\Controllers\Warehouse\StockReturnController;
use App\Http\Controllers\Warehouse\UpcomingVenueController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    // Brand context (session-backed active brand) + brand hub.
    Route::post('/brand-context', [BrandContextController::class, 'update'])->name('brand.context');
    Route::get('/brands/{brand}', [BrandHubController::class, 'show'])->middleware('permission:events.view')->name('brands.show');

    // ---------------------------------------------------------------------
    // Workspaces (UI shell)
    // ---------------------------------------------------------------------
    Route::get('/permitter', [WorkspaceController::class, 'permitter'])->middleware('permission:fjp.view')->name('workspace.permitter');
    Route::get('/tim', [WorkspaceController::class, 'tim'])->middleware('permission:events.view')->name('workspace.tim');
    Route::get('/gudang', [WorkspaceController::class, 'gudang'])->middleware('permission:warehouse.view')->name('workspace.gudang');
    Route::get('/dapur', [WorkspaceController::class, 'dapur'])->middleware('permission:kitchen.view')->name('workspace.dapur');
    Route::get('/pic', [WorkspaceController::class, 'pic'])->middleware('permission:events.view')->name('workspace.pic');
    Route::get('/admin', [WorkspaceController::class, 'admin'])->middleware('permission:reports.view')->name('workspace.admin');
    Route::get('/admin-event', [WorkspaceController::class, 'adminEvent'])->middleware('permission:reports.view')->name('workspace.admin-event');
    Route::get('quarterly-targets', [QuarterlyTargetController::class, 'index'])->middleware('permission:targets.manage')->name('quarterly-targets.index');
    Route::put('quarterly-targets/{brand}', [QuarterlyTargetController::class, 'updateForBrand'])->middleware('permission:targets.manage')->name('quarterly-targets.update');

    // ---------------------------------------------------------------------
    // Venues
    // ---------------------------------------------------------------------
    Route::get('venues', [VenueController::class, 'index'])->middleware('permission:venues.view')->name('venues.index');
    Route::post('venues', [VenueController::class, 'store'])->middleware('permission:venues.approve')->name('venues.store');
    Route::post('venues/{venue}/approve', [VenueController::class, 'approve'])->middleware('permission:venues.approve')->name('venues.approve');
    Route::post('venues/{venue}/reject', [VenueController::class, 'reject'])->middleware('permission:venues.approve')->name('venues.reject');
    Route::get('verifications', [VerificationController::class, 'index'])->name('verifications.index');

    // ---------------------------------------------------------------------
    // Events (fixed routes before parameterised ones)
    // ---------------------------------------------------------------------
    Route::get('events', [EventController::class, 'index'])->middleware('permission:events.view')->name('events.index');
    Route::get('events/create', [EventController::class, 'create'])->middleware('permission:events.create')->name('events.create');
    Route::post('events', [EventController::class, 'store'])->middleware('permission:events.create')->name('events.store');
    Route::get('events/{event}', [EventController::class, 'show'])->middleware('permission:events.view')->name('events.show');
    Route::get('events/{event}/edit', [EventController::class, 'edit'])->middleware('permission:events.update')->name('events.edit');
    Route::put('events/{event}', [EventController::class, 'update'])->middleware('permission:events.update')->name('events.update');
    Route::delete('events/{event}', [EventController::class, 'destroy'])->middleware('permission:events.delete')->name('events.destroy');
    Route::patch('events/{event}/status', [EventController::class, 'updateStatus'])->middleware('permission:events.update')->name('events.status');
    Route::post('events/{event}/close', [EventController::class, 'close'])->middleware('permission:events.close')->name('events.close');
    Route::post('events/{event}/team', [EventController::class, 'assignTeam'])->middleware('permission:events.assign_team')->name('events.team.assign');
    Route::patch('events/{event}/team/{member}', [EventController::class, 'updateTeam'])->middleware('permission:events.assign_team')->name('events.team.update');
    Route::delete('events/{event}/team/{member}', [EventController::class, 'removeTeam'])->middleware('permission:events.assign_team')->name('events.team.remove');

    // ---------------------------------------------------------------------
    // Standalone team schedules (not linked to FJP)
    // ---------------------------------------------------------------------
    Route::get('team-schedules', [TeamScheduleController::class, 'index'])->middleware('permission:team_schedules.view')->name('team-schedules.index');
    Route::post('team-schedules', [TeamScheduleController::class, 'store'])->middleware('permission:team_schedules.manage')->name('team-schedules.store');
    Route::put('team-schedules/{teamSchedule}', [TeamScheduleController::class, 'update'])->middleware('permission:team_schedules.manage')->name('team-schedules.update');
    Route::delete('team-schedules/{teamSchedule}', [TeamScheduleController::class, 'destroy'])->middleware('permission:team_schedules.manage')->name('team-schedules.destroy');
    Route::put('team-schedules/{teamSchedule}/members', [TeamScheduleController::class, 'updateMembers'])->middleware('permission:team_schedules.assign_members')->name('team-schedules.members.update');
    Route::delete('team-schedules/{teamSchedule}/members/{member}', [TeamScheduleController::class, 'removeMember'])->middleware('permission:team_schedules.assign_members')->name('team-schedules.members.destroy');
    Route::patch('team-schedules/{teamSchedule}/remark', [TeamScheduleController::class, 'updateRemark'])->middleware('permission:team_schedules.assign_members')->name('team-schedules.remark');
    Route::get('pic-team-notes', [PicTeamNoteController::class, 'index'])->middleware('permission:pic_team_notes.manage')->name('pic-team-notes.index');
    Route::post('pic-team-notes', [PicTeamNoteController::class, 'store'])->middleware('permission:pic_team_notes.manage')->name('pic-team-notes.store');
    Route::put('pic-team-notes/{picTeamNote}', [PicTeamNoteController::class, 'update'])->middleware('permission:pic_team_notes.manage')->name('pic-team-notes.update');
    Route::delete('pic-team-notes/{picTeamNote}', [PicTeamNoteController::class, 'destroy'])->middleware('permission:pic_team_notes.manage')->name('pic-team-notes.destroy');

    // Field document uploads for team members and review access for Admin Event.
    Route::get('document-reports', [DocumentReportController::class, 'index'])->middleware('permission:document_reports.view')->name('document-reports.index');
    Route::post('document-reports', [DocumentReportController::class, 'store'])->middleware('permission:document_reports.create')->name('document-reports.store');
    Route::put('document-reports/{report}', [DocumentReportController::class, 'update'])->middleware('permission:document_reports.create')->name('document-reports.update');
    Route::post('document-reports/{report}/photos', [DocumentReportController::class, 'storePhotos'])->middleware('permission:document_reports.create')->name('document-reports.photos.store');
    Route::delete('document-reports/{report}/documents/{document}', [DocumentReportController::class, 'destroyPhoto'])->middleware('permission:document_reports.create')->name('document-reports.documents.destroy');
    Route::put('document-reports/{report}/documents/{document}', [DocumentReportController::class, 'replaceDocument'])->middleware('permission:document_reports.create')->name('document-reports.documents.replace');
    Route::get('document-reports/{report}/documents/{document}/preview', [DocumentReportController::class, 'preview'])->middleware('permission:document_reports.view')->name('document-reports.documents.preview');
    Route::get('activity-reports', [ActivityReportController::class, 'index'])->middleware('permission:activity_reports.view')->name('activity-reports.index');
    Route::post('activity-reports', [ActivityReportController::class, 'store'])->middleware('permission:activity_reports.create')->name('activity-reports.store');
    Route::put('activity-reports/{report}', [ActivityReportController::class, 'update'])->middleware('permission:activity_reports.create')->name('activity-reports.update');
    Route::post('activity-reports/{report}/photos', [ActivityReportController::class, 'storePhotos'])->middleware('permission:activity_reports.create')->name('activity-reports.photos.store');
    Route::delete('activity-reports/{report}/documents/{document}', [ActivityReportController::class, 'destroyPhoto'])->middleware('permission:activity_reports.create')->name('activity-reports.documents.destroy');
    Route::put('activity-reports/{report}/documents/{document}', [ActivityReportController::class, 'replaceDocument'])->middleware('permission:activity_reports.create')->name('activity-reports.documents.replace');
    Route::get('activity-reports/{report}/documents/{document}/preview', [ActivityReportController::class, 'preview'])->middleware('permission:activity_reports.view')->name('activity-reports.documents.preview');
    Route::get('team-reports', [TeamReportsController::class, 'index'])->middleware('permission:team_reports.view')->name('team-reports.index');
    Route::get('team-reports/download', [TeamReportsController::class, 'download'])->middleware('permission:team_reports.view')->name('team-reports.download');
    Route::get('team-reports/documents/download', [TeamReportsController::class, 'downloadDocuments'])->middleware('permission:team_reports.view')->name('team-reports.documents.download');
    Route::get('team-reports/quick/{reportId}/photo', [TeamReportsController::class, 'quickPhoto'])->middleware('permission:team_reports.view')->whereNumber('reportId')->name('team-reports.quick-photo');
    Route::get('team-reports/{type}/{reportId}/download', [TeamReportsController::class, 'downloadReport'])->middleware('permission:team_reports.view')->whereNumber('reportId')->name('team-reports.report-download');
    Route::get('team-reports/{type}/{reportId}/documents/{documentId}', [TeamReportsController::class, 'document'])->middleware('permission:team_reports.view')->whereNumber('reportId')->whereNumber('documentId')->name('team-reports.document');

    // ---------------------------------------------------------------------
    // FJP target quartal (separate route for workspace tab)
    // ---------------------------------------------------------------------
    Route::get('/fjp/target-quartal', [QuarterlyTargetController::class, 'fjpIndex'])->middleware('permission:targets.manage')->name('fjp.quarterly-targets.index');
    Route::put('/fjp/target-quartal', [QuarterlyTargetController::class, 'update'])->middleware('permission:targets.manage')->name('fjp.quarterly-targets.update');
    Route::post('/fjp/target-quartal/rules', [QuarterlyTargetRuleController::class, 'store'])->middleware('permission:targets.manage')->name('fjp.quarterly-target-rules.store');
    Route::put('/fjp/target-quartal/rules/{quarterlyTargetRule}', [QuarterlyTargetRuleController::class, 'update'])->middleware('permission:targets.manage')->name('fjp.quarterly-target-rules.update');
    Route::delete('/fjp/target-quartal/rules/{quarterlyTargetRule}', [QuarterlyTargetRuleController::class, 'destroy'])->middleware('permission:targets.manage')->name('fjp.quarterly-target-rules.destroy');

    // ---------------------------------------------------------------------
    // FJP
    // ---------------------------------------------------------------------
    Route::get('fjp-non-reguler', [NonRegularFjpController::class, 'index'])->middleware('permission:fjp.view')->name('fjp.non-regular.index');
    Route::get('fjp-non-reguler/venues/search', [NonRegularFjpController::class, 'searchVenues'])->middleware('permission:fjp.view')->name('fjp.non-regular.venues.search');
    Route::get('fjp-non-reguler/dataset/search', [NonRegularFjpController::class, 'searchDataset'])->middleware('permission:fjp.view')->name('fjp.non-regular.dataset.search');
    Route::post('fjp-non-reguler', [NonRegularFjpController::class, 'store'])->middleware('permission:fjp.create')->name('fjp.non-regular.store');
    Route::put('fjp-non-reguler/{fjp}', [NonRegularFjpController::class, 'update'])->middleware('permission:fjp.update')->name('fjp.non-regular.update');
    Route::patch('fjp-non-reguler/{fjp}/status', [NonRegularFjpController::class, 'updateStatus'])->middleware('permission:fjp.status.update')->name('fjp.non-regular.status');
    Route::delete('fjp-non-reguler/{fjp}', [NonRegularFjpController::class, 'destroy'])->middleware('permission:fjp.delete')->name('fjp.non-regular.destroy');
    Route::get('fjp/team-schedule-preview', [FjpController::class, 'teamSchedulePreview'])->middleware('permission:fjp.assign_team_members')->name('fjp.team-schedule-preview');
    Route::post('fjp/team-schedule', [FjpController::class, 'scheduleTeamGroups'])->middleware('permission:fjp.assign_team_members')->name('fjp.team-schedule');
    Route::post('fjp/team-group', [FjpController::class, 'assignTeamGroup'])->middleware('permission:fjp.assign_team_members')->name('fjp.team-group');
    Route::patch('fjp/team-group/{teamGroupId}', [FjpController::class, 'updateTeamScheduleGroup'])->middleware('permission:fjp.assign_team_members')->name('fjp.team-group.update');
    Route::delete('fjp/team-group/{teamGroupId}/members/{personnel}', [FjpController::class, 'removePersonnelFromTeamScheduleGroup'])->middleware('permission:fjp.assign_team_members')->name('fjp.team-group.members.destroy');
    Route::post('fjp/team-group/{teamGroupId}/schools', [FjpController::class, 'addSchoolToTeamScheduleGroup'])->middleware('permission:fjp.assign_team_members')->name('fjp.team-group.schools.store');
    Route::get('fjp', [FjpController::class, 'index'])->middleware('permission:fjp.view')->name('fjp.index');
    Route::post('fjp', [FjpController::class, 'store'])->middleware('permission:fjp.create')->name('fjp.store');
    Route::post('fjp/dapodik-schools', [FjpController::class, 'storeDapodikSchool'])->middleware('permission:fjp.create')->name('fjp.dapodik-schools.store');
    Route::post('fjp/dapodik-schools/batch', [FjpController::class, 'storeDapodikSchools'])->middleware('permission:fjp.create')->name('fjp.dapodik-schools.batch');
    Route::get('fjp/{fjp}', [FjpController::class, 'show'])->middleware('permission:fjp.view')->name('fjp.show');
    Route::patch('fjp/{fjp}/status', [FjpController::class, 'updateStatus'])->middleware('permission:fjp.status.update')->name('fjp.status');
    Route::get('fjp/{fjp}/edit', [FjpController::class, 'edit'])->middleware('permission:fjp.update')->name('fjp.edit');
    Route::put('fjp/{fjp}', [FjpController::class, 'update'])->middleware('permission:fjp.update')->name('fjp.update');
    Route::patch('fjp/{fjp}/inline', [FjpController::class, 'updateInline'])->middleware('permission:fjp.update')->name('fjp.inline');
    Route::delete('fjp/{fjp}', [FjpController::class, 'destroy'])->middleware('permission:fjp.delete')->name('fjp.destroy');
    Route::post('fjp/{fjp}/dapodik', [FjpController::class, 'syncDapodik'])->middleware('permission:fjp.update')->name('fjp.dapodik');
    Route::post('fjp/{fjp}/attachments', [FjpController::class, 'uploadAttachment'])->middleware('permission:fjp.update')->name('fjp.attachments.store');

    // ---------------------------------------------------------------------
    // Dapodik school lookup (proxied to dapo.kemendikdasmen.go.id)
    // ---------------------------------------------------------------------
    Route::get('dapodik/search', [DapodikController::class, 'search'])->middleware('permission:fjp.view')->name('dapodik.search');
    Route::get('dapodik/{npsn}', [DapodikController::class, 'show'])->where('npsn', '[A-Za-z0-9]+')->middleware('permission:fjp.view')->name('dapodik.show');

    // ---------------------------------------------------------------------
    // Permits
    // ---------------------------------------------------------------------
    Route::get('permits', [PermitController::class, 'index'])->middleware('permission:permits.view')->name('permits.index');
    Route::get('permits/create', [PermitController::class, 'create'])->middleware('permission:permits.create')->name('permits.create');
    Route::post('permits', [PermitController::class, 'store'])->middleware('permission:permits.create')->name('permits.store');
    Route::get('permits/{permit}', [PermitController::class, 'show'])->middleware('permission:permits.view')->name('permits.show');
    Route::post('permits/{permit}/transition', [PermitController::class, 'transition'])->middleware('permission:permits.view')->name('permits.transition');
    Route::post('permits/{permit}/documents', [PermitController::class, 'uploadDocument'])->middleware('permission:permits.update')->name('permits.documents.store');

    // ---------------------------------------------------------------------
    // Warehouse
    // ---------------------------------------------------------------------
    Route::prefix('warehouse')->name('warehouse.')->middleware('permission:warehouse.view')->group(function () {
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/create', [ProductController::class, 'create'])->middleware('permission:warehouse.manage')->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->middleware('permission:warehouse.manage')->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:warehouse.manage')->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->middleware('permission:warehouse.manage')->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('permission:warehouse.manage')->name('products.destroy');

        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/mios', [InventoryController::class, 'mios'])->name('inventory.mios');
        Route::get('inventory/movements', [InventoryController::class, 'movements'])->name('inventory.movements');
        Route::get('inventory/{product}/stock-card', [StockCardController::class, 'show'])->name('inventory.stock-card');
        Route::post('inventory/adjust', [InventoryController::class, 'adjust'])->middleware('permission:warehouse.manage')->name('inventory.adjust');
        Route::get('venues/upcoming', [UpcomingVenueController::class, 'index'])->name('venues.upcoming');

        Route::get('receipts', [StockReceiptController::class, 'index'])->name('receipts.index');
        Route::get('receipts/create', [StockReceiptController::class, 'create'])->middleware('permission:warehouse.manage')->name('receipts.create');
        Route::post('receipts', [StockReceiptController::class, 'store'])->middleware('permission:warehouse.manage')->name('receipts.store');
        Route::get('receipts/{slip}', [StockReceiptController::class, 'show'])->name('receipts.show');
        Route::patch('receipts/{slip}/number', [StockReceiptController::class, 'updateNumber'])->middleware('permission:warehouse.manage')->name('receipts.number');
        Route::get('receipts/{receipt}/photo', [StockReceiptController::class, 'downloadPhoto'])->name('receipts.photo');

        Route::get('omf', [OmfController::class, 'index'])->name('omf.index');
        Route::get('omf/create', [OmfController::class, 'create'])->middleware('permission:warehouse.manage')->name('omf.create');
        Route::post('omf', [OmfController::class, 'store'])->middleware('permission:warehouse.manage')->name('omf.store');
        Route::get('omf/{omf}', [OmfController::class, 'show'])->name('omf.show');
        Route::patch('omf/{omf}/number', [OmfController::class, 'updateNumber'])->middleware('permission:warehouse.manage')->name('omf.number');

        Route::get('returns', [StockReturnController::class, 'index'])->name('returns.index');
        Route::get('returns/create', [StockReturnController::class, 'create'])->middleware('permission:warehouse.return')->name('returns.create');
        Route::post('returns', [StockReturnController::class, 'store'])->middleware('permission:warehouse.return')->name('returns.store');
        Route::get('returns/{stockReturn}/photo', [StockReturnController::class, 'downloadPhoto'])->name('returns.photo');
    });

    Route::prefix('warehouse')->name('warehouse.')->middleware('permission:warehouse.request')->group(function () {
        Route::get('mrv', [MrvController::class, 'index'])->name('mrv.index');
        Route::get('mrv/create', [MrvController::class, 'create'])->name('mrv.create');
        Route::get('mrv/bulk/create', [MrvController::class, 'createBulk'])->name('mrv.bulk.create');
        Route::post('mrv/bulk', [MrvController::class, 'storeBulk'])->name('mrv.bulk.store');
        Route::post('mrv', [MrvController::class, 'store'])->name('mrv.store');
        Route::get('mrv/{mrv}', [MrvController::class, 'show'])->name('mrv.show');
        Route::patch('mrv/{mrv}/number', [MrvController::class, 'updateNumber'])->middleware('permission:warehouse.manage')->name('mrv.number');
        Route::post('mrv/{mrv}/approve', [MrvController::class, 'approve'])->middleware('permission:warehouse.approve')->name('mrv.approve');
        Route::post('mrv/{mrv}/reject', [MrvController::class, 'reject'])->middleware('permission:warehouse.approve')->name('mrv.reject');
        Route::post('mrv/{mrv}/issue', [MrvController::class, 'issue'])->middleware('permission:warehouse.issue')->name('mrv.issue');
        Route::get('mrv/{mrv}/photo', [MrvController::class, 'downloadPhoto'])->name('mrv.photo');
    });

    // ---------------------------------------------------------------------
    // Kitchen
    // ---------------------------------------------------------------------
    Route::get('kitchen', [KitchenController::class, 'index'])->middleware('permission:kitchen.view')->name('kitchen.index');
    Route::get('kitchen/create', [KitchenController::class, 'create'])->middleware('permission:kitchen.manage')->name('kitchen.create');
    Route::post('kitchen', [KitchenController::class, 'store'])->middleware('permission:kitchen.manage')->name('kitchen.store');
    Route::prefix('kitchen')->name('kitchen.')->middleware('permission:kitchen.manage')->group(function () {
        Route::get('schedule', [KitchenScheduleController::class, 'index'])->name('schedule');
        Route::get('documentation/washing', [KitchenDocumentationController::class, 'washing'])->name('documentation.washing');
        Route::post('documentation/washing', [KitchenDocumentationController::class, 'storeWashing'])->name('documentation.washing.store');
        Route::get('documentation/cooking', [KitchenDocumentationController::class, 'cooking'])->name('documentation.cooking');
        Route::post('documentation/cooking', [KitchenDocumentationController::class, 'storeCooking'])->name('documentation.cooking.store');
        Route::get('documentation/photos/{photo}', [KitchenDocumentationController::class, 'photo'])->name('documentation.photo');
        Route::put('documentation/photos/{photo}', [KitchenDocumentationController::class, 'replacePhoto'])->name('documentation.photo.replace');
        Route::delete('documentation/photos/{photo}', [KitchenDocumentationController::class, 'destroyPhoto'])->name('documentation.photo.destroy');
        Route::get('equipment', [KitchenEquipmentController::class, 'index'])->name('equipment.index');
        Route::post('equipment', [KitchenEquipmentController::class, 'store'])->name('equipment.store');
        Route::put('equipment/{equipment}', [KitchenEquipmentController::class, 'update'])->name('equipment.update');
        Route::delete('equipment/{equipment}', [KitchenEquipmentController::class, 'destroy'])->name('equipment.destroy');
    });
    Route::get('kitchen/{kitchen}', [KitchenController::class, 'show'])->middleware('permission:kitchen.view')->name('kitchen.show');
    Route::patch('kitchen/{kitchen}/status', [KitchenController::class, 'updateStatus'])->middleware('permission:kitchen.manage')->name('kitchen.status');
    Route::post('kitchen/{kitchen}/reports', [KitchenController::class, 'addReport'])->middleware('permission:kitchen.manage')->name('kitchen.reports.store');
    Route::post('kitchen/{kitchen}/reports/washing', [KitchenController::class, 'storeWashingReport'])->middleware('permission:kitchen.manage')->name('kitchen.reports.washing');
    Route::post('kitchen/{kitchen}/reports/cooking', [KitchenController::class, 'storeCookingReport'])->middleware('permission:kitchen.manage')->name('kitchen.reports.cooking');
    Route::post('kitchen/{kitchen}/reports/ready', [KitchenController::class, 'storeReadyReport'])->middleware('permission:kitchen.manage')->name('kitchen.reports.ready');
    Route::get('kitchen-reports/{report}/photo', [KitchenController::class, 'downloadPhoto'])->middleware('permission:kitchen.view')->name('kitchen.reports.photo');
    Route::get('kitchen-reports/{report}/washing-photo', [KitchenController::class, 'downloadWashingPhoto'])->middleware('permission:kitchen.view')->name('kitchen.reports.washing-photo');
    Route::get('kitchen-reports/{report}/ready-photo', [KitchenController::class, 'downloadReadyPhoto'])->middleware('permission:kitchen.view')->name('kitchen.reports.ready-photo');
    Route::get('kitchen-report-media/{media}', [KitchenController::class, 'downloadMedia'])->middleware('permission:kitchen.view')->name('kitchen.reports.media');
    Route::delete('kitchen-report-media/{media}', [KitchenController::class, 'destroyMedia'])->middleware('permission:kitchen.manage')->name('kitchen.reports.media.destroy');
    Route::get('kitchen-reports', [KitchenReportsController::class, 'index'])->middleware('permission:kitchen_reports.view')->name('kitchen-reports.index');
    Route::get('kitchen-reports/download', [KitchenReportsController::class, 'download'])->middleware('permission:kitchen_reports.view')->name('kitchen-reports.download');
    Route::get('kitchen-reports/documentation-photos/{photo}/preview', [KitchenReportsController::class, 'previewDocumentationPhoto'])
        ->middleware('permission:kitchen_reports.view')
        ->name('kitchen-reports.documentation-photo.preview');
    Route::get('kitchen-reports/documentation-photos/{photo}/download', [KitchenReportsController::class, 'downloadDocumentationPhoto'])
        ->middleware('permission:kitchen_reports.view')
        ->name('kitchen-reports.documentation-photo.download');
    Route::get('kitchen-reports/report-media/{media}/preview', [KitchenReportsController::class, 'previewKitchenReportMedia'])
        ->middleware('permission:kitchen_reports.view')
        ->name('kitchen-reports.report-media.preview');
    Route::get('kitchen-reports/report-media/{media}/download', [KitchenReportsController::class, 'downloadKitchenReportMedia'])
        ->middleware('permission:kitchen_reports.view')
        ->name('kitchen-reports.report-media.download');

    // ---------------------------------------------------------------------
    // Reports
    // ---------------------------------------------------------------------
    Route::get('reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('reports/by-event', [ReportController::class, 'byEvent'])->middleware('permission:reports.view')->name('reports.by-event');
    Route::get('reports/daily', [ReportController::class, 'daily'])->middleware('permission:reports.view')->name('reports.daily');
    Route::get('reports/daily/export', [ReportController::class, 'dailyExport'])->middleware('permission:reports.view')->name('reports.daily.export');
    Route::get('reports/create', [ReportController::class, 'create'])->middleware('permission:reports.create')->name('reports.create');
    Route::post('reports', [ReportController::class, 'store'])->middleware('permission:reports.create')->name('reports.store');
    Route::get('reports/{report}', [ReportController::class, 'show'])->middleware('permission:reports.view')->name('reports.show');
    Route::put('reports/{report}', [ReportController::class, 'update'])->middleware('permission:reports.create')->name('reports.update');
    Route::post('reports/{report}/submit', [ReportController::class, 'submit'])->middleware('permission:reports.create')->name('reports.submit');
    Route::post('reports/{report}/verify', [ReportController::class, 'verify'])->middleware('permission:reports.verify')->name('reports.verify');
    Route::post('reports/{report}/revision', [ReportController::class, 'revision'])->middleware('permission:reports.revision')->name('reports.revision');

    // ---------------------------------------------------------------------
    // Quick reports
    // ---------------------------------------------------------------------
    Route::get('quick-reports', [QuickReportController::class, 'index'])->middleware('permission:quick_reports.view')->name('quick-reports.index');
    Route::get('quick-reports/history', [QuickReportController::class, 'history'])->middleware('permission:quick_reports.view')->name('quick-reports.history');
    Route::get('quick-reports/create', [QuickReportController::class, 'create'])->middleware('permission:quick_reports.create')->name('quick-reports.create');
    Route::post('quick-reports', [QuickReportController::class, 'store'])->middleware('permission:quick_reports.create')->name('quick-reports.store');
    Route::get('quick-reports/{report}', [QuickReportController::class, 'show'])->middleware('permission:quick_reports.view')->name('quick-reports.show');
    Route::get('quick-reports/{report}/photo', [QuickReportController::class, 'downloadPhoto'])->middleware('permission:quick_reports.view')->name('quick-reports.photo');
    Route::get('quick-reports/{report}/media/{media}', [QuickReportController::class, 'downloadMedia'])->middleware('permission:quick_reports.view')->name('quick-reports.media');

    // ---------------------------------------------------------------------
    // Attendance
    // ---------------------------------------------------------------------
    Route::get('attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance.view')->name('attendance.index');
    Route::get('attendance/payroll', [AttendanceController::class, 'payroll'])->middleware('permission:attendance.payroll')->name('attendance.payroll');
    Route::post('attendance', [AttendanceController::class, 'store'])->middleware('permission:attendance.create')->name('attendance.store');
    Route::post('attendance/{attendance}/evidence', [AttendanceController::class, 'uploadPreDepartureEvidence'])->middleware('permission:attendance.create')->name('attendance.evidence');
    Route::post('attendance/{attendance}/check-in', [AttendanceController::class, 'checkIn'])->middleware('permission:attendance.create')->name('attendance.check-in');
    Route::post('attendance/{attendance}/check-out', [AttendanceController::class, 'checkOut'])->middleware('permission:attendance.create')->name('attendance.check-out');
    Route::post('attendance/{attendance}/invalidate', [AttendanceController::class, 'invalidate'])->middleware('permission:attendance.manage')->name('attendance.invalidate');
    Route::patch('attendance/{attendance}/correct', [AttendanceController::class, 'correct'])->middleware('permission:attendance.manage')->name('attendance.correct');

    // ---------------------------------------------------------------------
    // Team
    // ---------------------------------------------------------------------
    Route::get('team', [TeamController::class, 'index'])->middleware('permission:events.view')->name('team.index');

    // ---------------------------------------------------------------------
    // Documents
    // ---------------------------------------------------------------------
    Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::get('fjp-attachments/{attachment}/download', [DocumentController::class, 'downloadFjp'])->name('fjp.attachments.download');
    Route::get('permit-documents/{document}/download', [DocumentController::class, 'downloadPermit'])->name('permits.documents.download');

    // ---------------------------------------------------------------------
    // Admin
    // ---------------------------------------------------------------------
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->middleware('permission:admin.users.manage')->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->middleware('permission:admin.users.manage')->name('users.create');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:admin.users.manage')->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:admin.users.manage')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:admin.users.manage')->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:admin.users.manage')->name('users.destroy');

        Route::get('personnel', [PersonnelController::class, 'index'])->middleware('permission:admin.personnel.manage')->name('personnel.index');
        Route::post('personnel', [PersonnelController::class, 'store'])->middleware('permission:admin.personnel.manage')->name('personnel.store');
        Route::put('personnel/{personnel}', [PersonnelController::class, 'update'])->middleware('permission:admin.personnel.manage')->name('personnel.update');
        Route::delete('personnel/{personnel}', [PersonnelController::class, 'destroy'])->middleware('permission:admin.personnel.manage')->name('personnel.destroy');

        Route::get('master-data', [MasterDataController::class, 'index'])->middleware('permission:admin.settings.manage')->name('master.index');
        Route::post('master-data/{type}', [MasterDataController::class, 'store'])->middleware('permission:admin.settings.manage')->name('master.store');
        Route::put('master-data/{type}/{id}', [MasterDataController::class, 'update'])->middleware('permission:admin.settings.manage')->name('master.update');
        Route::delete('master-data/{type}/{id}', [MasterDataController::class, 'destroy'])->middleware('permission:admin.settings.manage')->name('master.destroy');

        Route::get('settings', [SettingController::class, 'index'])->middleware('permission:admin.settings.manage')->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->middleware('permission:admin.settings.manage')->name('settings.update');
        Route::post('shift-rates', [SettingController::class, 'storeShiftRate'])->middleware('permission:admin.settings.manage')->name('shift-rates.store');
        Route::put('shift-rates/{shiftRate}', [SettingController::class, 'updateShiftRate'])->middleware('permission:admin.settings.manage')->name('shift-rates.update');
        Route::delete('shift-rates/{shiftRate}', [SettingController::class, 'destroyShiftRate'])->middleware('permission:admin.settings.manage')->name('shift-rates.destroy');

        Route::get('quarterly-targets', [QuarterlyTargetController::class, 'adminIndex'])->middleware('permission:admin.settings.manage')->name('quarterly-targets.index');
        Route::put('quarterly-targets', [QuarterlyTargetController::class, 'update'])->middleware('permission:admin.settings.manage')->name('quarterly-targets.update');
        Route::post('quarterly-targets/rules', [QuarterlyTargetRuleController::class, 'store'])->middleware('permission:admin.settings.manage')->name('quarterly-target-rules.store');
        Route::put('quarterly-targets/rules/{quarterlyTargetRule}', [QuarterlyTargetRuleController::class, 'update'])->middleware('permission:admin.settings.manage')->name('quarterly-target-rules.update');
        Route::delete('quarterly-targets/rules/{quarterlyTargetRule}', [QuarterlyTargetRuleController::class, 'destroy'])->middleware('permission:admin.settings.manage')->name('quarterly-target-rules.destroy');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:admin.audit.view')->name('audit.index');

        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:admin.roles.manage')->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission:admin.roles.manage')->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:admin.roles.manage')->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:admin.roles.manage')->name('roles.destroy');

        Route::get('system', [SystemHealthController::class, 'index'])->middleware('permission:admin.system.view')->name('system.index');

        Route::get('logs', [LogViewerController::class, 'index'])->middleware('permission:admin.logs.view')->name('logs.index');
        Route::get('logs/download', [LogViewerController::class, 'download'])->middleware('permission:admin.logs.view')->name('logs.download');
    });

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
