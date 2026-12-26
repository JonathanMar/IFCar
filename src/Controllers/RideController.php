<?php

declare(strict_types=1);

namespace IFCar\Controllers;

use DateTimeImmutable;
use IFCar\App;
use IFCar\Domain\DemoData;
use IFCar\Domain\Places;
use IFCar\Domain\Ride;
use IFCar\Domain\Rides;
use IFCar\Domain\User;
use IFCar\Domain\Users;
use IFCar\Domain\Validator;
use IFCar\Http\HttpException;
use IFCar\Http\RateLimiter;
use IFCar\Http\Request;
use IFCar\Http\Response;

final readonly class RideController extends Controller
{
    private Rides $rides;

    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->rides = new Rides($app->pdo);
    }

    public function home(): Response
    {
        if ($this->app->user !== null) {
            return Response::redirect('/caronas');
        }
        $this->refillDemo();

        return $this->app->view('inicio', 'Caronas para o campus', ['rides' => $this->rides->upcoming(limit: 3)]);
    }

    public function index(Request $request): Response
    {
        $this->refillDemo();
        $from = Places::exists($request->query('de')) ? $request->query('de') : '';
        $to = Places::exists($request->query('para')) ? $request->query('para') : '';
        $date = $request->query('dia');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $date = '';
        }
        $page = max(1, min(500, (int) $request->query('pagina')));
        $rides = $this->rides->upcoming($from, $to, $date, $page);

        return $this->app->view('caronas', 'Próximas caronas', [
            'rides' => array_slice($rides, 0, Rides::PER_PAGE),
            'hasNext' => count($rides) > Rides::PER_PAGE,
            'from' => $from, 'to' => $to, 'date' => $date, 'page' => $page,
        ]);
    }

    public function createForm(): Response
    {
        if ($this->app->mustConfirmEmail()) {
            return Response::redirect('/confirmar-email');
        }
        // A maioria das caronas é para daqui a pouco: sugere sair em 15 minutos, em horário redondo.
        $soon = intdiv(time() + 15 * 60 + 299, 300) * 300;

        return $this->formView([
            'car' => (string) $this->user()->car, 'seats' => '3', 'date' => date('Y-m-d', $soon), 'time' => date('H:i', $soon),
        ]);
    }

    public function create(Request $request): Response
    {
        if ($this->app->mustConfirmEmail()) {
            return Response::redirect('/confirmar-email');
        }
        $v = new Validator();
        $origin = $request->post('origin');
        $destination = $request->post('destination');
        $v->route($origin, $destination);
        $car = $v->text('car', $request->post('car'), 2, 60, 'o veículo');
        $notes = $v->text('notes', $request->post('notes'), 0, 280, 'observações');
        $v->meetingPoint($origin, $destination, $notes);
        $departsAt = $v->departure($request->post('date'), $request->post('time'));
        $seats = $v->seats($request->post('seats'));
        $phone = $v->phone($request->post('phone'));
        if ($v->errors !== [] || $departsAt === null) {
            return $this->formView([
                'origin' => $origin, 'destination' => $destination, 'car' => $car, 'notes' => $notes,
                'date' => $request->post('date'), 'time' => $request->post('time'), 'seats' => $request->post('seats'),
                'phone' => $request->post('phone'),
            ], $v->errors);
        }
        (new RateLimiter($this->app->pdo))->hit('ride:' . $this->user()->id, 20, 3600);
        $id = $this->rides->create($this->user()->id, $origin, $destination, $departsAt, $seats, $car, $notes);
        $this->savePhone($phone);
        $this->app->session->flash('Carona publicada.');

        return Response::redirect("/caronas/$id");
    }

    public function show(Request $request, int $id): Response
    {
        return $this->showView($id);
    }

    /**
     * @param array<string, string> $old
     * @param array<string, string> $errors
     */
    private function showView(int $id, array $old = [], array $errors = []): Response
    {
        $ride = $this->ride($id);
        $user = $this->user();
        $passengers = $this->rides->passengers($id);
        $isDriver = $ride->driverId === $user->id;
        $isPassenger = in_array($user->id, array_column($passengers, 'id'), true);

        return $this->app->view('carona', "$ride->origin a $ride->destination", [
            'ride' => $ride,
            'isDriver' => $isDriver,
            'isPassenger' => $isPassenger,
            // Contatos só chegam à tela de quem participa da carona.
            'passengers' => $isDriver ? $passengers : [],
            'driver' => $isPassenger ? (new Users($this->app->pdo))->find($ride->driverId) : null,
            'askPhone' => $user->phone === null,
            'old' => $old,
            'errors' => $errors,
        ], $errors === [] ? 200 : 422);
    }

    public function book(Request $request, int $id): Response
    {
        $ride = $this->ride($id);
        if ($this->app->mustConfirmEmail()) {
            return Response::redirect('/confirmar-email');
        }
        $v = new Validator();
        $phone = $v->phone($request->post('phone'));
        if ($v->errors !== []) {
            return $this->showView($id, ['phone' => $request->post('phone')], $v->errors);
        }
        $this->rides->book($id, $this->user()->id);
        $this->savePhone($phone);
        $this->tellDriver($ride, $this->app->notices->booked(...));
        $this->app->session->flash('Vaga reservada. Combine os detalhes com quem dirige.');

        return Response::redirect("/caronas/$id");
    }

    public function unbook(Request $request, int $id): Response
    {
        $ride = $this->ride($id);
        $this->rides->unbook($id, $this->user()->id);
        $this->tellDriver($ride, $this->app->notices->unbooked(...));
        $this->app->session->flash('Reserva cancelada. A vaga voltou para a lista.');

        return Response::redirect("/caronas/$id");
    }

    public function cancel(Request $request, int $id): Response
    {
        $ride = $this->ride($id);
        if ($ride->driverId !== $this->user()->id) {
            throw new HttpException(403, 'Só quem oferece a carona pode cancelá-la.');
        }
        $this->rides->cancel($id, $this->user()->id);
        $passengers = $this->rides->passengers($id);
        $sent = array_map(fn (User $p): bool => $this->app->notices->rideCancelled($p, $ride), $passengers);
        $this->app->session->flash(match (true) {
            $passengers === [] => 'Carona cancelada.',
            $this->app->config->demo, in_array(false, $sent, true) => 'Carona cancelada. Avise os passageiros pelo telefone.',
            default => 'Carona cancelada. Os passageiros receberam um e-mail.',
        });

        return Response::redirect("/caronas/$id");
    }

    public function mine(): Response
    {
        return $this->app->view('minhas-viagens', 'Minhas viagens', [
            'driving' => $this->rides->drivenBy($this->user()->id),
            'riding' => $this->rides->bookedBy($this->user()->id),
        ]);
    }

    /** Quem ainda não tem telefone pode informar ao reservar ou oferecer; o já salvo só muda no perfil. */
    private function savePhone(?string $phone): void
    {
        if ($phone !== null && $this->user()->phone === null) {
            (new Users($this->app->pdo))->setPhone($this->user()->id, $phone);
        }
    }

    /** @param callable(User, User, Ride): bool $notice */
    private function tellDriver(Ride $ride, callable $notice): void
    {
        $driver = (new Users($this->app->pdo))->find($ride->driverId);
        if ($driver !== null) {
            $notice($driver, $this->user(), $ride);
        }
    }

    private function ride(int $id): Ride
    {
        return $this->rides->find($id) ?? throw new HttpException(404, 'Esta carona não existe mais.');
    }

    private function refillDemo(): void
    {
        if ($this->app->config->demo) {
            (new DemoData($this->app->pdo))->refill();
        }
    }

    /**
     * @param array<string, string> $old
     * @param array<string, string> $errors
     */
    private function formView(array $old, array $errors = []): Response
    {
        return $this->app->view('nova-carona', 'Oferecer carona', [
            'old' => $old, 'errors' => $errors, 'askPhone' => $this->user()->phone === null,
        ], $errors === [] ? 200 : 422);
    }
}
