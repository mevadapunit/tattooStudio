<?php

declare(strict_types=1);

namespace App\Http\Controllers\Spa\Customers;

use App\Domain\Billing\Services\TableExport;
use App\Domain\People\Actions\CreateCustomer;
use App\Domain\People\Actions\DeleteCustomer;
use App\Domain\People\Actions\SendCustomerInvite;
use App\Domain\People\Actions\UpdateCustomer;
use App\Domain\People\Exceptions\CustomersFailure;
use App\Domain\People\Queries\CustomerQuery;
use App\Domain\People\Services\CustomerAvailability;
use App\Domain\People\Services\CustomerExport;
use App\Domain\People\Services\CustomerPayments;
use App\Domain\People\Services\CustomerSummary;
use App\Domain\Spa\Enums\PanelRole;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Spa\People\Customers\AvailabilityRequest;
use App\Http\Requests\Spa\People\Customers\CustomerListRequest;
use App\Http\Requests\Spa\People\Customers\CustomerSheetRequest;
use App\Http\Resources\Spa\People\Customers\CustomerRowResource;
use App\Models\Customers;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin › Customers (/admin/customers, /admin/walk-in-customers) and the customer detail page:
 * list with All / Registered / Walk-in tabs, export, add, edit, set-password invite, delete.
 */
final class AdminCustomerController extends SpaController
{
    private const SORT = ['createdAt' => 'users.id', 'name' => 'users.name', 'email' => 'users.email'];

    public function __construct(private readonly CustomerQuery $customers) {}

    /** GET /admin/customers */
    public function index(CustomerListRequest $request): JsonResponse
    {
        $query = $this->listQuery($request)
            ->leftJoin('users as creator', 'creator.id', '=', 'users.created_by')
            ->select('users.*', 'creator.name as creator_name', 'creator.type as creator_type');

        return response()->json($this->paginate($query, $request, self::SORT, fn (User $u): array => (new CustomerRowResource($u))->resolve($request), '-createdAt'));
    }

    /** GET /admin/customers/counts */
    public function counts(CustomerListRequest $request): JsonResponse
    {
        return response()->json($this->customers->counts($this->scope($request)));
    }

    /** GET /admin/customers/export?format=preview|xlsx|csv|pdf */
    public function export(CustomerListRequest $request, CustomerExport $export, TableExport $table): Response
    {
        return $table->send($export->spec($this->listQuery($request), $request->type()), $request->exportFormat(), $request->exportColumns());
    }

    /** GET /admin/customers/availability?email=&username= */
    public function availability(AvailabilityRequest $request, CustomerAvailability $availability): JsonResponse
    {
        return response()->json($availability->check($request->query('email'), $request->query('username')));
    }

    /** GET /admin/customers/{id} */
    public function show(Request $request, int $id, CustomerSummary $summary): JsonResponse
    {
        $this->allow('manage');

        return response()->json($summary->for($this->find($request, $id)));
    }

    /** GET /admin/customers/{id}/payments (payment history card). */
    public function payments(Request $request, int $id, CustomerPayments $payments): JsonResponse
    {
        $this->allow('manage');
        $customer = $this->find($request, $id);

        return response()->json($this->paginate($payments->query($customer), $request, CustomerPayments::SORT, fn (object $p): array => $payments->row($p), '-date') + ['totals' => $payments->totals($customer)]);
    }

    /** POST /admin/customers */
    public function store(CustomerSheetRequest $request, CustomerAvailability $availability, CreateCustomer $create): JsonResponse
    {
        $data = $request->data();
        $availability->assertAvailable((string) $data->email, (string) $data->username);
        $customer = $create->handle($data, $request->actor(), $request->role());

        return $this->ok([
            'id' => (int) $customer->id,
            'message' => $data->sendInvite ? 'Customer added. We emailed them a link to set their password.' : 'Customer added.',
        ]);
    }

    /** PUT /admin/customers/{id} */
    public function update(CustomerSheetRequest $request, int $id, UpdateCustomer $update): JsonResponse
    {
        $update->handle($this->find($request, $id), $request->data());

        return $this->ok(['message' => 'Customer updated.']);
    }

    /** POST /admin/customers/{id}/invite */
    public function invite(Request $request, int $id, SendCustomerInvite $invite): JsonResponse
    {
        $this->allow('manage');

        return $this->ok(['message' => $invite->handle($this->find($request, $id))]);
    }

    /** DELETE /admin/customers/{id} */
    public function destroy(Request $request, int $id, DeleteCustomer $delete): JsonResponse
    {
        $this->allow('delete');
        $delete->handle($this->find($request, $id));

        return $this->ok(['message' => 'Customer deleted.']);
    }

    private function scope(Request $request): Builder
    {
        return $this->customers->adminScope($this->user(), PanelRole::from((string) $this->role()));
    }

    private function listQuery(CustomerListRequest $request): Builder
    {
        return $this->customers->ofType($this->customers->search($this->scope($request), $request->search()), $request->type());
    }

    private function find(Request $request, int $id): User
    {
        return $this->scope($request)->whereKey($id)->first() ?? throw CustomersFailure::notFound('This customer');
    }

    private function allow(string $ability): void
    {
        Gate::forUser($this->user())->authorize($ability, Customers::class);
    }
}
