<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Customer - Twezimbe Microfinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --twezimbe-blue: #0061ff;
            --twezimbe-navy: #1e293b;
            --twezimbe-light-blue: #f0f7ff;
            --text-main: #334155;
            --border-color: #e2e8f0;
            --danger: #ef4444;
        }
        
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background-color: #f8fafc;
            color: var(--text-main);
            padding: 40px 0;
        }
        
        .page-header {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--twezimbe-light-blue);
        }

        .form-section {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 28px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        
        .section-title {
            color: var(--twezimbe-blue);
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-label { font-weight: 600; font-size: 0.85rem; color: #475569; }

        .form-control, .form-select {
            border: 1.5px solid var(--border-color);
            border-radius: 10px;
            padding: 12px;
            background-color: #ffffff;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: var(--twezimbe-blue);
            box-shadow: 0 0 0 4px rgba(0, 97, 255, 0.1);
            outline: none;
        }

        .profile-preview-circle {
            width: 110px; height: 110px;
            border-radius: 50%; border: 3px solid var(--twezimbe-blue);
            background: var(--twezimbe-light-blue);
            overflow: hidden; margin: 0 auto;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        #profileImageDisplay { width: 100%; height: 100%; object-fit: cover; }

        .btn-twezimbe {
            background: linear-gradient(135deg, var(--twezimbe-blue), #004ecc);
            color: white; border: none; padding: 16px 35px;
            border-radius: 12px; font-weight: 700;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-twezimbe:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 97, 255, 0.3);
            color: white;
        }

        .live-badge {
            background: var(--twezimbe-navy);
            color: white;
            border-radius: 20px; padding: 25px;
            position: sticky; top: 20px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .live-badge .text-muted { color: #94a3b8 !important; }

        .required:after { content: " *"; color: var(--danger); }
        .invalid-feedback { font-size: 0.75rem; font-weight: 600; }

        .back-btn {
            background: white;
            border: 1px solid var(--border-color);
            color: var(--twezimbe-navy);
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            transition: all 0.2s;
        }
        .back-btn:hover {
            background: var(--twezimbe-light-blue);
            color: var(--twezimbe-blue);
            border-color: var(--twezimbe-blue);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header d-flex justify-content-between align-items-end">
            <div>
                <h1 class="fw-extrabold" style="color: var(--twezimbe-navy);"><i class="fas fa-user-plus me-2 text-primary"></i>Customer Onboarding</h1>
                <p class="text-muted m-0">Electronic Know Your Customer (e-KYC) System</p>
            </div>
            <a href="admin.php" class="back-btn">
                <i class="fas fa-chevron-left me-2"></i> Dashboard
            </a>
        </div>

        <form id="customerForm" action="save_customer.php" method="POST" enctype="multipart/form-data" novalidate>
            <div class="row">
                <div class="col-lg-8">
                    
                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-camera"></i>Identity Photo</h4>
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center">
                                <div class="profile-preview-circle">
                                    <i class="fas fa-user fa-3x" style="color: #cbd5e1;" id="placeholderIcon"></i>
                                    <img id="profileImageDisplay" src="" style="display:none;">
                                </div>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Customer Profile Picture</label>
                                <input type="file" class="form-control" id="profilePic" name="profilePic" accept="image/*">
                                <small class="text-muted mt-2 d-block">Accepted formats: JPG, PNG (Max 2MB)</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-user-circle"></i>Personal Information</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">First Name</label>
                                <input type="text" class="form-control" id="firstName" name="firstName" placeholder="e.g. John" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Last Name</label>
                                <input type="text" class="form-control" id="lastName" name="lastName" placeholder="e.g. Doe" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="example@mail.com">
                                <div id="emailFeedback" class="invalid-feedback">Duplicate email detected.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" placeholder="07XXXXXXXX" maxlength="10" required>
                                <div id="phoneFeedback" class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Date of Birth</label>
                                <input type="date" class="form-control" name="dateOfBirth" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Gender</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Choose...</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-map-marked-alt"></i>Residential Details</h4>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label required">Street / Landmark</label>
                                <input type="text" class="form-control" name="address" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">City</label>
                                <input type="text" class="form-control" name="city" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">District</label>
                                <input type="text" class="form-control" name="district" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Village</label>
                                <input type="text" class="form-control" name="village">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-fingerprint"></i>Government Identification</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">ID Type</label>
                                <select class="form-select" id="idType" name="idType" required>
                                    <option value="national_id">National ID (Uganda)</option>
                                    <option value="passport">East African Passport</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">ID Number (NIN)</label>
                                <input type="text" class="form-control" id="idNumber" name="idNumber" placeholder="CM/CF..." maxlength="14" required style="text-transform: uppercase;">
                                <div id="ninFeedback" class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-hand-holding-dollar"></i>Financial Profile</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Occupation</label>
                                <input type="text" class="form-control" name="occupation" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Est. Monthly Income (UGX)</label>
                                <input type="number" class="form-control" name="monthlyIncome">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Account Category</label>
                                <select class="form-select" id="accountType" name="accountType" required>
                                    <option value="savings">Basic Savings Account</option>
                                    <option value="current">Business Current Account</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Initial Opening Deposit (UGX)</label>
                                <input type="number" class="form-control" id="initialDeposit" name="initialDeposit" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4 class="section-title"><i class="fas fa-shield-alt"></i>Emergency Contact (Next of Kin)</h4>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label required">Kin Full Name</label>
                                <input type="text" class="form-control" name="kinName" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Relationship</label>
                                <select class="form-select" name="kinRelationship" required>
                                    <option value="">Select Relationship...</option>
                                    <option value="Spouse">Spouse</option>
                                    <option value="Father">Father</option>
                                    <option value="Mother">Mother</option>
                                    <option value="Brother">Brother</option>
                                    <option value="Sister">Sister</option>
                                    <option value="Son">Son</option>
                                    <option value="Daughter">Daughter</option>
                                    <option value="Guardian">Guardian</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label required">Kin Phone Number</label>
                                <input type="tel" class="form-control" name="kinPhone" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kin Residential Address</label>
                                <input type="text" class="form-control" name="kinAddress">
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 mb-5 d-flex gap-3">
                        <button type="submit" class="btn btn-twezimbe btn-lg shadow-sm">
                            <i class="fas fa-check-circle me-2"></i> Register Customer
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg" style="border-radius: 12px;">Reset Form</button>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="live-badge">
                        <h6 class="text-uppercase small fw-bold mb-4" style="color: var(--twezimbe-blue);">Member Preview</h6>
                        <div class="text-center mb-4">
                            <img id="sidePreviewAvatar" src="https://ui-avatars.com/api/?name=User&background=0061ff&color=ffffff" class="rounded-circle border-0" style="width: 85px; height: 85px; object-fit: cover; box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
                        </div>
                        <div class="mb-3 border-bottom border-secondary pb-2">
                            <small class="text-muted d-block">Account Holder</small>
                            <span id="previewName" class="h6 fw-bold">New Member</span>
                        </div>
                        <div class="mb-3 border-bottom border-secondary pb-2">
                            <small class="text-muted d-block">Contact</small>
                            <span id="previewPhone" class="fw-bold">--</span>
                        </div>
                        <div class="mb-0">
                            <small class="text-muted d-block">Opening Balance</small>
                            <span id="previewDeposit" class="h5 fw-bold text-info">UGX 0</span>
                        </div>
                        <div class="mt-4 p-2 rounded bg-dark bg-opacity-25 small">
                            <i class="fas fa-info-circle me-1 text-info"></i> Data is verified against national registry.
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        const form = document.getElementById('customerForm');
        const phone = document.getElementById('phone');
        const nin = document.getElementById('idNumber');
        const email = document.getElementById('email');

        function setErr(el, msg, feedbackId) {
            el.classList.add('is-invalid');
            const fb = document.getElementById(feedbackId);
            fb.innerText = msg;
            fb.style.display = 'block';
        }

        function clearErr(el, feedbackId) {
            el.classList.remove('is-invalid');
            document.getElementById(feedbackId).style.display = 'none';
        }

        phone.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if(this.value.length > 0 && !this.value.startsWith('07')) {
                setErr(this, "Must start with 07", 'phoneFeedback');
            } else if (this.value.length > 0 && this.value.length < 10) {
                setErr(this, "Must be exactly 10 digits", 'phoneFeedback');
            } else {
                clearErr(this, 'phoneFeedback');
                if(this.value.length === 10) checkDB('phone', this.value);
            }
        });

        nin.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            if(this.value.length >= 2 && !this.value.startsWith('CM') && !this.value.startsWith('CF')) {
                setErr(this, "Must start with CM or CF", 'ninFeedback');
            } else if (this.value.length > 0 && this.value.length !== 14) {
                setErr(this, "NIN must be 14 characters", 'ninFeedback');
            } else {
                clearErr(this, 'ninFeedback');
                if(this.value.length === 14) checkDB('nin', this.value);
            }
        });

        email.addEventListener('blur', function() {
            if(this.value.includes('@')) checkDB('email', this.value);
        });

        function checkDB(type, val) {
            fetch(`check_duplicates.php?type=${type}&value=${val}`)
                .then(res => res.json())
                .then(data => {
                    if(data.exists) {
                        const target = type === 'nin' ? nin : (type === 'phone' ? phone : email);
                        const fb = type === 'nin' ? 'ninFeedback' : (type === 'phone' ? 'phoneFeedback' : 'emailFeedback');
                        setErr(target, `This ${type.toUpperCase()} is already registered!`, fb);
                    }
                });
        }

        document.querySelectorAll('#firstName, #lastName, #phone, #initialDeposit').forEach(el => {
            el.addEventListener('input', () => {
                const fn = document.getElementById('firstName').value;
                const ln = document.getElementById('lastName').value;
                document.getElementById('previewName').innerText = (fn + ' ' + ln).trim() || 'New Member';
                document.getElementById('previewPhone').innerText = phone.value || '--';
                document.getElementById('previewDeposit').innerText = 'UGX ' + (parseInt(document.getElementById('initialDeposit').value) || 0).toLocaleString();
            });
        });

        document.getElementById('profilePic').addEventListener('change', function(e) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                document.getElementById('profileImageDisplay').src = ev.target.result;
                document.getElementById('profileImageDisplay').style.display = 'block';
                document.getElementById('placeholderIcon').style.display = 'none';
                document.getElementById('sidePreviewAvatar').src = ev.target.result;
            };
            reader.readAsDataURL(e.target.files[0]);
        });
    </script>
</body>
</html>