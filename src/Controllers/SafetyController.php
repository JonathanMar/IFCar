<?php

declare(strict_types=1);

namespace IFCar\Controllers;

use IFCar\Domain\Reports;
use IFCar\Domain\Rides;
use IFCar\Domain\User;
use IFCar\Domain\Users;
use IFCar\Domain\Validator;
use IFCar\Http\HttpException;
use IFCar\Http\RateLimiter;
use IFCar\Http\Request;
use IFCar\Http\Response;

/** Denúncias entre quem dividiu uma carona e o painel de quem cuida do IFCar. */
final readonly class SafetyController extends Controller
{
    public function reportForm(Request $request, int $rideId): Response
    {
        return $this->reportView($rideId, $this->others($rideId));
    }

    public function report(Request $request, int $rideId): Response
    {
        $others = $this->others($rideId);
        $v = new Validator();
        $person = $request->post('person');
        if (!array_key_exists($person, $others)) {
            $v->errors['person'] = 'Escolha a pessoa.';
        }
        $reason = $request->post('reason');
        if (!array_key_exists($reason, Reports::REASONS)) {
            $v->errors['reason'] = 'Escolha o motivo.';
        }
        $details = $v->text('details', $request->post('details'), 10, 500, 'o que aconteceu');
        if ($v->errors !== []) {
            return $this->reportView($rideId, $others, ['person' => $person, 'reason' => $reason, 'details' => $details], $v->errors);
        }
        (new RateLimiter($this->app->pdo))->hit('report:' . $this->user()->id, 10, 3600);
        (new Reports($this->app->pdo))->create($this->user()->id, (int) $person, $rideId, $reason, $details);
        foreach ($this->app->config->adminEmails as $admin) {
            $this->app->notices->reported($admin);
        }
        $this->app->session->flash('Denúncia enviada. Quem cuida do IFCar vai analisar, e a outra pessoa não é avisada.');

        return Response::redirect("/caronas/$rideId");
    }

    public function admin(): Response
    {
        $this->requireAdmin();

        return $this->app->view('admin', 'Administração', [
            'reports' => (new Reports($this->app->pdo))->open(),
            'suspended' => (new Users($this->app->pdo))->suspended(),
        ]);
    }

    public function suspend(Request $request, int $userId): Response
    {
        $this->requireAdmin();
        if ($userId === $this->user()->id) {
            throw new HttpException(403, 'Você não pode suspender a própria conta.');
        }
        $rides = new Rides($this->app->pdo);
        $affected = [];
        foreach ($rides->openDrivenBy($userId) as $ride) {
            $affected[] = [$ride, $rides->passengers($ride->id)];
        }
        (new Users($this->app->pdo))->suspend($userId);
        foreach ($affected as [$ride, $passengers]) {
            foreach ($passengers as $passenger) {
                $this->app->notices->rideCancelled($passenger, $ride);
            }
        }
        $this->app->session->flash('Conta suspensa. As próximas caronas dela foram canceladas e os passageiros, avisados.');

        return Response::redirect('/admin');
    }

    public function reactivate(Request $request, int $userId): Response
    {
        $this->requireAdmin();
        (new Users($this->app->pdo))->reactivate($userId);
        $this->app->session->flash('Conta reativada.');

        return Response::redirect('/admin');
    }

    public function resolve(Request $request, int $reportId): Response
    {
        $this->requireAdmin();
        (new Reports($this->app->pdo))->resolve($reportId);
        $this->app->session->flash('Denúncia arquivada.');

        return Response::redirect('/admin');
    }

    /** Para quem não administra, o painel não existe. */
    private function requireAdmin(): void
    {
        if (!$this->app->isAdmin()) {
            throw new HttpException(404, 'Esta página não existe ou mudou de endereço.');
        }
    }

    /**
     * Quem dirige pode denunciar passageiros; passageiro, só quem dirige.
     *
     * @return array<int, string>
     */
    private function others(int $rideId): array
    {
        $rides = new Rides($this->app->pdo);
        $ride = $rides->find($rideId) ?? throw new HttpException(404, 'Esta carona não existe mais.');
        $passengers = $rides->passengers($rideId);
        $me = $this->user()->id;
        if ($ride->driverId === $me) {
            return array_column(array_map(static fn (User $p): array => ['id' => $p->id, 'name' => $p->name], $passengers), 'name', 'id');
        }
        if (!in_array($me, array_column($passengers, 'id'), true)) {
            throw new HttpException(403, 'Só quem participa da carona pode fazer uma denúncia sobre ela.');
        }

        return [$ride->driverId => $ride->driverName];
    }

    /**
     * @param array<int, string> $others
     * @param array<string, string> $old
     * @param array<string, string> $errors
     */
    private function reportView(int $rideId, array $others, array $old = [], array $errors = []): Response
    {
        return $this->app->view('denunciar', 'Denunciar', [
            'rideId' => $rideId, 'others' => $others, 'old' => $old, 'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }
}
