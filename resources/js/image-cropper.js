window.imageCropper = function () {
    var nw = 0, nh = 0;
    return {
        modalOpen: false,
        objectUrl: null,
        zoom: 1,
        uploading: false,
        progress: 0,
        error: null,

        openFile: function (event) {
            var file = event.target.files[0];
            if (!file) return;
            event.target.value = '';
            if (this.objectUrl) URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = URL.createObjectURL(file);
            var self = this;
            var img = new Image();
            img.onload = function () {
                nw = img.naturalWidth;
                nh = img.naturalHeight;
                self.zoom = 1;
                self.modalOpen = true;
            };
            img.src = this.objectUrl;
        },

        confirmCrop: function () {
            var size = Math.min(nw, nh) / this.zoom;
            var x = (nw - size) / 2;
            var y = (nh - size) / 2;
            var src = this.objectUrl;
            var wire = this.$wire;
            var self = this;
            var img = new Image();
            img.onload = function () {
                var canvas = document.createElement('canvas');
                canvas.width = 800;
                canvas.height = 800;
                canvas.getContext('2d').drawImage(img, x, y, size, size, 0, 0, 800, 800);
                canvas.toBlob(function (blob) {
                    var file = new File([blob], 'image.jpg', { type: 'image/jpeg' });
                    self.cancel();
                    self.uploading = true;
                    self.progress = 0;
                    self.error = null;
                    wire.upload(
                        'imageUpload',
                        file,
                        function () { self.uploading = false; },
                        function () { self.uploading = false; self.error = 'Upload failed. Please try again.'; },
                        function (e) { self.progress = e.detail.progress; }
                    );
                }, 'image/jpeg', 0.88);
            };
            img.src = src;
        },

        cancel: function () {
            this.modalOpen = false;
            this.zoom = 1;
            if (this.objectUrl) {
                URL.revokeObjectURL(this.objectUrl);
                this.objectUrl = null;
            }
        },
    };
};
