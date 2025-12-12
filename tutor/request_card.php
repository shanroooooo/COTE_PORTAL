<div class="col-lg-6 mb-4">
    <div class="card h-100 border-0 shadow-sm">
        <div class="card-header bg-<?php echo $request['status'] === 'pending' ? 'warning' : ($request['status'] === 'accepted' ? 'success' : 'danger'); ?> bg-opacity-10 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <div class="avatar-circle me-3" style="width: 40px; height: 40px; font-size: 0.9rem;">
                    <?php echo strtoupper(substr($request['first_name'], 0, 1) . substr($request['last_name'], 0, 1)); ?>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></h6>
                    <small class="text-muted"><?php echo htmlspecialchars($request['email']); ?></small>
                </div>
            </div>
            <span class="badge bg-<?php echo $request['status'] === 'pending' ? 'warning' : ($request['status'] === 'accepted' ? 'success' : 'danger'); ?> px-3 py-2">
                <i class="fas fa-<?php echo $request['status'] === 'pending' ? 'clock' : ($request['status'] === 'accepted' ? 'check' : 'times'); ?> me-1"></i>
                <?php echo ucfirst($request['status']); ?>
            </span>
        </div>
        <div class="card-body">
            <!-- Subject and Session Details -->
            <div class="mb-3">
                <h6 class="text-primary mb-2">
                    <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($request['subject_name']); ?>
                </h6>
                <div class="row g-2">
                    <div class="col-6">
                        <small class="text-muted d-block">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo formatDate($request['preferred_date']); ?>
                        </small>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo formatTime($request['preferred_time']); ?>
                        </small>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">
                            <i class="fas fa-hourglass-half me-1"></i>
                            <?php echo formatDuration($request['duration_minutes']); ?>
                        </small>
                    </div>
                    <?php if ($request['phone']): ?>
                    <div class="col-6">
                        <small class="text-muted d-block">
                            <i class="fas fa-phone me-1"></i>
                            <?php echo htmlspecialchars($request['phone']); ?>
                        </small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Message -->
            <?php if ($request['message']): ?>
                <div class="mb-3">
                    <div class="bg-light p-3 rounded">
                        <small class="text-muted d-block mb-1">
                            <i class="fas fa-comment me-1"></i>Message:
                        </small>
                        <p class="mb-0 small">"<?php echo htmlspecialchars($request['message']); ?>"</p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Request Timestamp -->
            <div class="mb-3">
                <small class="text-muted">
                    <i class="fas fa-calendar-plus me-1"></i>
                    Requested on <?php echo formatDate($request['created_at'], 'M d, Y g:i A'); ?>
                </small>
            </div>
            
            <!-- Action Buttons or Status -->
            <?php if ($request['status'] === 'pending'): ?>
                <div class="d-grid gap-2">
                    <button class="btn btn-success btn-sm" onclick="respondToRequest(<?php echo $request['id']; ?>, 'accepted')">
                        <i class="fas fa-check me-1"></i>Accept Request
                    </button>
                    <button class="btn btn-outline-danger btn-sm" onclick="respondToRequest(<?php echo $request['id']; ?>, 'rejected')">
                        <i class="fas fa-times me-1"></i>Decline Request
                    </button>
                </div>
            <?php else: ?>
                <div class="text-center py-2">
                    <div class="alert alert-<?php echo $request['status'] === 'accepted' ? 'success' : 'danger'; ?> alert-sm mb-0">
                        <i class="fas fa-<?php echo $request['status'] === 'accepted' ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                        <strong>Request <?php echo $request['status'] === 'accepted' ? 'accepted' : 'declined'; ?></strong>
                        <br>
                        <small><?php echo formatDate($request['updated_at'], 'M d, Y g:i A'); ?></small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
