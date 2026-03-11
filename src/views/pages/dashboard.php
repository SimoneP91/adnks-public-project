<div class="row g-4 mb-4">
	<div class="col-md-4">
		<div class="card bg-primary text-white">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<div>
						<h5 class="card-title">Eventi Totali</h5>
						<h3 class="mb-0 text-white"><?php echo $stats['total_events'] ?? 0; ?></h3>
					</div>
					<div class="align-self-center">
						<i class="bi bi-calendar-event display-6"></i>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="col-md-4">
		<div class="card bg-success text-white">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<div>
						<h5 class="card-title">Iscrizioni</h5>
						<h3 class="mb-0 text-white"><?php echo $stats['total_registrations'] ?? 0; ?></h3>
					</div>
					<div class="align-self-center">
						<i class="bi bi-person-plus display-6"></i>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="col-md-4">
		<div class="card bg-warning text-dark">
			<div class="card-body">
				<div class="d-flex justify-content-between">
					<div>
						<h5 class="card-title">Utenti</h5>
						<h3 class="mb-0 "><?php echo $stats['total_users'] ?? 0; ?></h3>
					</div>
					<div class="align-self-center">
						<i class="bi bi-people display-6"></i>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="row">
	<div class="col-md-12">
		<div class="card">
			<div class="card-header">
				<h5 class="mb-0">
					<i class="bi bi-calendar-week"></i>
					Eventi Prossimi
				</h5>
			</div>
			<div class="card-body">
				<?php if (!empty($upcoming_events)): ?>
					<div class="table-responsive">
						<table class="table table-striped">
							<thead>
								<tr>
									<th>Nome Evento</th>
									<th>Data</th>
									<th>Iscrizioni</th>
									<th>Azioni</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($upcoming_events as $event): ?>
									<tr>
										<td><?php echo htmlspecialchars($event['nome']); ?></td>
										<td><?php echo date('d/m/Y H:i', strtotime($event['dataEvento'])); ?></td>
										<td><span class="badge bg-primary"><?php echo $event['iscrizioni_count'] ?? 0; ?></span></td>
										<td>
											<button class="btn btn-sm btn-outline-primary" title='Iscritti' type="button" onclick="viewEvent(<?php echo $event['ID']; ?>)">
												<i class="bi bi-people"></i>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php else: ?>
					<p class="text-muted mb-0">Nessun evento programmato</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<script>
	function viewEvent(eventID) {
		window.location.href = `/iscrizioni?eventId=${eventID}`;
	}
</script>