        {{-- SIGNATURE PADS, shared by the issue and return note forms. Expects $formId and $isDraftEdit,
            plus $userSigBase64 / $managerSigBase64 when a saved note is opened. With $signOnly, saved
            signatures are locked and only the missing ones can be added --}}
        @php $signOnly = $signOnly ?? false; @endphp
        <div class="row mt-4">
            {{-- USER SIGNATURE --}}
            <div class="col-md-6">
                <label><strong>User Signature</strong></label>
                @if(!empty($userSigBase64))
                    <div id="user-saved">
                        <div style="border:1px solid #ccc; height:200px; background: white;">
                            <img src="data:image/png;base64,{{ $userSigBase64 }}" alt="Saved User Signature" style="width:100%; height:100%; object-fit:contain;">
                        </div>
                        @unless($signOnly)
                            <button type="button" id="user-resign" class="btn btn-outline-secondary mt-2">Sign Again</button>
                        @endunless
                    </div>
                @endif
                <div id="user-pad-wrap" @if(!empty($userSigBase64)) style="display:none;" @endif>
                    <div id="user-signature-container" style="border:1px solid #ccccccd4; width:100%; height:200px; position: relative; background: white;">
                        <canvas id="user-pad" style="width: 100%; height: 100%; display: block; touch-action: none;"></canvas>
                    </div>
                    <button type="button" id="user-clear" class="btn btn-secondary mt-2">Clear</button>
                </div>
                <input type="hidden" name="user_signature" id="user_signature">
            </div>

            {{-- MANAGER SIGNATURE --}}
            <div class="col-md-6">
                <label><strong>IT Manager Signature</strong></label>
                @if(!empty($managerSigBase64))
                    <div id="manager-saved">
                        <div style="border:1px solid #ccc; height:200px; background: white;">
                            <img src="data:image/png;base64,{{ $managerSigBase64 }}" alt="Saved IT Manager Signature" style="width:100%; height:100%; object-fit:contain;">
                        </div>
                        @unless($signOnly)
                            <button type="button" id="manager-resign" class="btn btn-outline-secondary mt-2">Sign Again</button>
                        @endunless
                    </div>
                @endif
                <div id="manager-pad-wrap" @if(!empty($managerSigBase64)) style="display:none;" @endif>
                    <div id="manager-signature-container" style="border:1px solid #ccc; width:100%; height:200px; position: relative; background: white;">
                        <canvas id="manager-pad" style="width: 100%; height: 100%; display: block; touch-action: none;"></canvas>
                    </div>
                    <button type="button" id="manager-clear" class="btn btn-secondary mt-2">Clear</button>
                </div>
                <input type="hidden" name="manager_signature" id="manager_signature">
            </div>
        </div>

{{-- Signature Pad JS --}}
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to resize canvas for signature pad
    function resizeCanvas(canvas, container) {
        const rect = container.getBoundingClientRect();
        const dpr = window.devicePixelRatio || 1;
        
        // Set canvas size to match container (accounting for DPR)
        canvas.width = rect.width * dpr;
        canvas.height = rect.height * dpr;
        
        // Scale context for high DPI displays
        const ctx = canvas.getContext('2d');
        ctx.scale(dpr, dpr);
        
        // Set CSS size to match container
        canvas.style.width = rect.width + 'px';
        canvas.style.height = rect.height + 'px';
    }

    // Initialize signature pads
    const userCanvas = document.getElementById('user-pad');
    const userContainer = document.getElementById('user-signature-container');
    const managerCanvas = document.getElementById('manager-pad');
    const managerContainer = document.getElementById('manager-signature-container');
    
    // Resize canvases first
    resizeCanvas(userCanvas, userContainer);
    resizeCanvas(managerCanvas, managerContainer);
    
    // Initialize SignaturePad instances
    const userPad = new SignaturePad(userCanvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'rgb(0, 0, 0)',
        minWidth: 1,
        maxWidth: 3,
    });
    
    const managerPad = new SignaturePad(managerCanvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: 'rgb(0, 0, 0)',
        minWidth: 1,
        maxWidth: 3,
    });


    // Clear buttons
    document.getElementById('user-clear').addEventListener('click', () => {
        userPad.clear();
    });

    document.getElementById('manager-clear').addEventListener('click', () => {
        managerPad.clear();
    });


    // Draft: replace a saved signature with an empty pad
    [['user', userPad, userCanvas, userContainer], ['manager', managerPad, managerCanvas, managerContainer]].forEach(function([who, pad, canvas, container]) {
        const button = document.getElementById(who + '-resign');
        if (!button) return;
        button.addEventListener('click', function() {
            document.getElementById(who + '-saved').style.display = 'none';
            document.getElementById(who + '-pad-wrap').style.display = '';
            resizeCanvas(canvas, container);
            pad.clear();
        });
    });

    // Resize signature pads when window is resized
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            // Save current signatures
            const userData = userPad.toData();
            const managerData = managerPad.toData();
            
            // Resize canvases
            resizeCanvas(userCanvas, userContainer);
            resizeCanvas(managerCanvas, managerContainer);
            
            // Clear and restore signatures
            userPad.clear();
            managerPad.clear();
            if (userData && userData.length > 0) {
                userPad.fromData(userData);
            }
            if (managerData && managerData.length > 0) {
                managerPad.fromData(managerData);
            }
        }, 250);
    });

    // Attach signatures on submit
    document.getElementById(@json($formId)).addEventListener("submit", function(e) {
        @if($signOnly)
        if (userPad.isEmpty() && managerPad.isEmpty()) {
            alert('Please add a signature before saving.');
            e.preventDefault();
            return;
        }
        @else
        const isDraft = e.submitter && e.submitter.value === 'draft';
        const managerSigned = !managerPad.isEmpty() || document.getElementById('manager-saved');
        if (!isDraft && !managerSigned) {
            @if($isDraftEdit)
                alert('The IT Manager must sign before the final save. Use "Save as Draft" to finish later.');
                e.preventDefault();
                return;
            @else
                if (!confirm('The IT Manager has not signed. A final note cannot be changed later.\n\nPress Cancel and use "Save as Draft" to add the signature later, or OK to save it as final now.')) {
                    e.preventDefault();
                    return;
                }
            @endif
        }
        @endif
        if (!userPad.isEmpty()) {
            document.getElementById('user_signature').value = userPad.toDataURL("image/png");
        }
        if (!managerPad.isEmpty()) {
            document.getElementById('manager_signature').value = managerPad.toDataURL("image/png");
        }
    });
});
</script>
