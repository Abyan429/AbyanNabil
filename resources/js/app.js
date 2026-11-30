import Alpine from 'alpinejs';
import {
    Chart,
    ArcElement,
    BarElement,
    CategoryScale,
    DoughnutController,
    BarController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Title,
    Tooltip,
    Filler,
} from 'chart.js';
import SignaturePad from 'signature_pad';

Chart.register(
    ArcElement,
    BarElement,
    CategoryScale,
    DoughnutController,
    BarController,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Title,
    Tooltip,
    Filler,
);

window.Alpine = Alpine;
Alpine.start();

window.initSignaturePad = (canvas, input) => {
    if (!canvas || !input) {
        return null;
    }

    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;
    canvas.getContext('2d').scale(ratio, ratio);

    const pad = new SignaturePad(canvas, {
        backgroundColor: 'rgb(255, 255, 255)',
        penColor: '#1e293b',
    });

    const sync = () => {
        input.value = pad.isEmpty() ? '' : pad.toDataURL('image/png');
    };

    pad.addEventListener('endStroke', sync);

    const clearButton = document.querySelector('[data-signature-clear]');
    clearButton?.addEventListener('click', () => {
        pad.clear();
        sync();
    });

    return pad;
};

window.initCamera = (video, input, preview) => {
    if (!video || !input) {
        return { stop: () => {} };
    }

    let stream = null;

    const start = async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            throw new Error('Kamera tidak tersedia pada perangkat ini.');
        }

        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        video.srcObject = stream;
        await video.play();
    };

    const capture = () => {
        if (!stream) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
        input.value = dataUrl;

        if (preview) {
            preview.src = dataUrl;
            preview.classList.remove('hidden');
        }
    };

    const stop = () => {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
    };

    return { start, capture, stop };
};

window.createChart = (element, config) => {
    if (!element) {
        return null;
    }

    return new Chart(element, config);
};
