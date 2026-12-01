<?php

namespace App\Http\Controllers;

use App\Models\Widget;
use App\Services\WidgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WidgetController extends Controller
{
    public function __construct(
        protected WidgetService $widgetService
    ) {}

    /**
     * List all widgets
     */
    public function index(): View
    {
        $widgets = Widget::where('organization_id', $this->organizationId())
            ->latest()
            ->paginate(20);

        return view('widgets.index', compact('widgets'));
    }

    /**
     * Show create widget page
     */
    public function create(Request $request): View
    {
        $type = $request->get('type', 'entry_popup');
        $templates = $this->widgetService->getWidgetTemplates();

        return view('widgets.create', compact('type', 'templates'));
    }

    /**
     * Store new widget
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:entry_popup,exit_popup,floating_button,slide_in_bar',
            'config' => 'required|json',
            'trigger_settings' => 'nullable|json',
        ]);

        try {
            $data = $request->all();
            $data['config'] = json_decode($request->config, true);
            $data['trigger_settings'] = $request->trigger_settings
                ? json_decode($request->trigger_settings, true)
                : null;

            $widget = $this->widgetService->createWidget($this->organizationId(), $data);

            return redirect()->route('widgets.show', $widget)
                ->with('success', 'Widget created successfully!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Show widget with embed code
     */
    public function show(Widget $widget): View
    {
        $this->authorizeWidget($widget);

        return view('widgets.show', compact('widget'));
    }

    /**
     * Edit widget
     */
    public function edit(Widget $widget): View
    {
        $this->authorizeWidget($widget);

        return view('widgets.edit', compact('widget'));
    }

    /**
     * Update widget
     */
    public function update(Request $request, Widget $widget): RedirectResponse
    {
        $this->authorizeWidget($widget);

        $request->validate([
            'name' => 'required|string|max:255',
            'config' => 'required|json',
            'trigger_settings' => 'nullable|json',
        ]);

        $data = $request->all();
        $data['config'] = json_decode($request->config, true);
        $data['trigger_settings'] = $request->trigger_settings
            ? json_decode($request->trigger_settings, true)
            : null;

        $this->widgetService->updateWidget($widget, $data);

        return redirect()->route('widgets.show', $widget)
            ->with('success', 'Widget updated!');
    }

    /**
     * Toggle widget active status
     */
    public function toggleStatus(Widget $widget): RedirectResponse
    {
        $this->authorizeWidget($widget);

        $widget->update(['is_active' => !$widget->is_active]);

        return back()->with('success', $widget->is_active ? 'Widget activated.' : 'Widget deactivated.');
    }

    /**
     * Delete widget
     */
    public function destroy(Widget $widget): RedirectResponse
    {
        $this->authorizeWidget($widget);

        $widget->delete();

        return redirect()->route('widgets.index')
            ->with('success', 'Widget deleted.');
    }

    protected function authorizeWidget(Widget $widget): void
    {
        if ($widget->organization_id !== $this->organizationId()) {
            abort(403);
        }
    }
}