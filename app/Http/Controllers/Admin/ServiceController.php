<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceSetting;
use App\Services\Otp\ServiceMail;
use App\Support\Audit;
use App\Support\Services;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Keys of outside services. Only an admin sees or changes them. */
class ServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $this->allow($request);
        $rows = ServiceSetting::all()->keyBy('code');

        return Inertia::render('Admin/Services', [
            'services' => collect(Services::all())->map(function (array $service, string $code) use ($rows) {
                $saved = $rows->get($code)?->values() ?? [];

                return [
                    'code' => $code, 'title' => $service['title'], 'note' => $service['note'], 'connected' => $service['connected'],
                    'active' => (bool) $rows->get($code)?->is_active,
                    // A saved secret never goes back to the browser, only the fact that there is one.
                    'fields' => collect($service['fields'])->map(fn (array $field, string $name) => [
                        'name' => $name, 'label' => $field[0], 'secret' => $field[1],
                        'value' => $field[1] ? '' : ($saved[$name] ?? ''), 'saved' => isset($saved[$name]),
                    ])->values(),
                ];
            })->values(),
        ]);
    }

    /** A blank secret keeps the saved one; naming it in "clear" removes it. */
    public function update(Request $request, string $code): RedirectResponse
    {
        $this->allow($request);
        $service = Services::all()[$code] ?? abort(404);
        $rules = ['is_active' => ['boolean'], 'clear' => ['array']];

        foreach ($service['fields'] as $name => $field) {
            $rules["values.$name"] = ['nullable', 'string', 'max:5000', ...($field[2] ?? [])];
        }

        $attributes = collect($service['fields'])->mapWithKeys(fn (array $field, string $name) => ["values.$name" => strtolower($field[0])])->all();
        $data = $request->validate($rules, [], $attributes);

        $row = ServiceSetting::forCode($code);
        $old = $row->values();
        $new = [];

        foreach ($service['fields'] as $name => $field) {
            $given = $data['values'][$name] ?? null;
            $keep = $field[1] && $given === null && ! in_array($name, $data['clear'] ?? [], true);
            $value = $keep ? ($old[$name] ?? null) : $given;

            if ($value !== null && $value !== '') {
                $new[$name] = $value;
            }
        }

        $row->fill([
            'settings' => $new, 'updated_by_admin_id' => $request->user('admin')->id,
            // Contact details have no switch: what is filled in is shown.
            'is_active' => $code === 'contact' || (bool) ($data['is_active'] ?? false),
        ])->save();

        // Which fields changed is recorded, never what they hold.
        $changed = array_keys(array_diff_assoc($new, $old) + array_diff_key($old, $new));
        Audit::admin($request->user('admin'), 'service.updated', 'service_settings', $row->id, null, ['service' => $code, 'changed' => $changed, 'active' => $row->is_active]);

        return back()->with('status', "{$service['title']} saved.");
    }

    public function testMail(Request $request, ServiceMail $mail): RedirectResponse
    {
        $this->allow($request);
        $admin = $request->user('admin');

        if (! ServiceSetting::active('mail')) {
            return back()->withErrors(['mail' => 'Save the email settings and switch them on first.']);
        }

        try {
            $mail->send($admin->email, 'Wheeltrack test email', 'Your email settings work.');
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['mail' => 'The test email could not be sent: '.$e->getMessage()]);
        }

        return back()->with('status', "Test email sent to {$admin->email}.");
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user('admin')->isPlatformAdmin(), 403);
    }
}
