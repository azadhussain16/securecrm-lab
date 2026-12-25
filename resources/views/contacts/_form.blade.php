<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">First name *</label>
        <input name="first_name" class="form-control" required maxlength="100">
    </div>
    <div class="col-md-6">
        <label class="form-label">Last name *</label>
        <input name="last_name" class="form-control" required maxlength="100">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control">
    </div>
    <div class="col-md-6">
        <label class="form-label">Job title</label>
        <input name="job_title" class="form-control" maxlength="120">
    </div>
    <div class="col-md-4">
        <label class="form-label">Phone</label>
        <input name="phone" class="form-control" maxlength="50">
    </div>
    <div class="col-md-4">
        <label class="form-label">Mobile</label>
        <input name="mobile" class="form-control" maxlength="50">
    </div>
    <div class="col-md-4">
        <label class="form-label">Date of birth</label>
        <input type="date" name="date_of_birth" class="form-control">
    </div>
    <div class="col-12">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control" rows="2" maxlength="2000"></textarea>
    </div>
    <div class="col-12">
        <input type="hidden" name="is_primary" value="0">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_primary" value="1">
            <label class="form-check-label">Primary contact</label>
        </div>
    </div>
</div>
