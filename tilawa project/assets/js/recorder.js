// Audio Recorder for Quran Recitation Platform

let mediaRecorder;
let audioChunks = [];
let isRecording = false;

const recordBtn = document.getElementById('recordBtn');
const stopBtn = document.getElementById('stopBtn');
const audioPreview = document.getElementById('audioPreview');
const audioPlayback = document.getElementById('audioPlayback');
const recordedAudioInput = document.getElementById('recorded_audio');
const uploadForm = document.getElementById('uploadForm');

if (recordBtn && stopBtn) {
    recordBtn.addEventListener('click', startRecording);
    stopBtn.addEventListener('click', stopRecording);
}

async function startRecording() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        
        mediaRecorder = new MediaRecorder(stream, {
            mimeType: 'audio/webm;codecs=opus'
        });
        
        audioChunks = [];
        
        mediaRecorder.ondataavailable = (event) => {
            if (event.data.size > 0) {
                audioChunks.push(event.data);
            }
        };
        
        mediaRecorder.onstop = () => {
            const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
            const audioUrl = URL.createObjectURL(audioBlob);
            audioPlayback.src = audioUrl;
            audioPreview.classList.add('active');
            
            // Convert to base64 for form submission
            const reader = new FileReader();
            reader.onloadend = () => {
                recordedAudioInput.value = reader.result;
            };
            reader.readAsDataURL(audioBlob);
            
            // Stop all tracks
            stream.getTracks().forEach(track => track.stop());
        };
        
        mediaRecorder.start();
        isRecording = true;
        
        recordBtn.style.display = 'none';
        stopBtn.style.display = 'inline-block';
        
    } catch (error) {
        console.error('Error accessing microphone:', error);
        alert('خطأ في الوصول إلى الميكروفون. يرجى التحقق من الصلاحيات.');
    }
}

function stopRecording() {
    if (mediaRecorder && isRecording) {
        mediaRecorder.stop();
        isRecording = false;
        
        recordBtn.style.display = 'inline-block';
        stopBtn.style.display = 'none';
    }
}

// Handle form submission
if (uploadForm) {
    uploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(uploadForm);
        const submitBtn = uploadForm.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        
        submitBtn.disabled = true;
        submitBtn.textContent = 'جاري الرفع...';
        
        try {
            const response = await fetch('api/upload_recitation.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('تم رفع التلاوة بنجاح!');
                window.location.reload();
            } else {
                alert('خطأ: ' + result.message);
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        } catch (error) {
            console.error('Error:', error);
            alert('حدث خطأ أثناء رفع التلاوة');
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
}

