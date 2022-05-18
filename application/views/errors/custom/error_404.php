<?php $this->load->view($_header);?>
	<body class="no-skin">
		<style>

			body {
			    display: flex;
			    justify-content: center; /* 水平居中 */
			    align-items: center;     /* 垂直居中 */
			    height: 100vh;
			    background: #fffdf7;
			    text-align: center;
			}
			.moon-wrap {
			    position: relative;
			    z-index: 2;
			    left: 30%;
			    width:50%;
			    padding-top:2%;
			    padding-bottom: 41%;
			}

			img.eye {
			    left: 0;
			    z-index: 3;
			}

			img.moon {
			    left: 0;
			}

			.cloud-wrap {
			    position: absolute;
			    z-index: 4;
			    bottom: -2%;
			    height: 104px;
			    width: 100%;
			}

			img.cloud1 {
			    left: 50%;
			    bottom: 43px;
			    z-index: 1;
			    width: 30%;
			}

			img.cloud2 {
			    left: 35%;
			    z-index: 2;
			    bottom: 28px;
			    width: 23%;
			}

			img.cloud3 {
			    bottom: 19px;
			    z-index: 3;
			    left: 48%;
			    width: 20%;
			}
			a.btn-back {
			    display: inline-block;
			    padding: 15px 50px;
			    border: 1px #3a3d46 solid;
			    background: #fff;
			    color: #43464f;
			    font-weight: bold;
			    font-family: '微軟正黑體';
			    font-size: 20px;
			    transition: .5s;
			}
			a.btn-back:hover{
				background: #3a3d46;
				color: #fff;
				text-decoration: none;
			}
			.warp-404{text-align: center}
			.tip {
			    display: block;
			    padding:0px 10px 50px;
			    color: black;
			    font: bold 30px Arial, sans-serif;
			    position: relative;
			}

			.tip:before, .tip:after {
			    content: attr(title);
			    padding: 0px 10px 50px;
			    color: rgba(255,255,255,.1);
			    position: absolute;
			}

			.tip:before { top: 1px; left: 1px }
			.tip:after  { top: 2px; left: 2px }
			.animate {
				width:90%;
			    max-width: 560px;
    			height: 0;
			    overflow: hidden;
			    left:0;
			    position: relative;
    			padding-bottom: 51.7%;
			}

			.animate img {
			    position: absolute;
			    max-width: 100%;
			}

			img.txt4.left {
			    left: 0;
			    top: 0;
			    width: 37%;
			}
			img.txt4.right {
			    right: 0;
			    top: 0;
			    width: 37%;
			}
			.cloud1{
				animation: myAnimation 8s ease .3s infinite alternate;
			}
			.cloud2{
				animation: myAnimation2 8s ease .5s infinite alternate;
			}
			.cloud3{
				animation: myAnimation 10s ease 0s infinite alternate;
			}
			@keyframes myAnimation{
			    0% { transform: translateX(0%);}
			    50% { transform: translateX(-10%);}
			  100% { transform: translateX(0%);}
			}

			@-webkit-keyframes myAnimation{
			    0% { transform: translateX(0%);}
			    50% { transform: translateX(-10%);}
			  100% { transform: translateX(0%);}
			}
			@keyframes myAnimation2{
			    0% { transform: translateX(0%);}
			    50% { transform: translateX(10%);}
			  100% { transform: translateX(0%);}
			}

			@-webkit-keyframes myAnimation2{
			    0% { transform: translateX(0%);}
			    50% { transform: translateX(10%);}
			  100% { transform: translateX(0%);}
			}

			.moon-wrap{
				animation: moonAnimate 20s ease .3s infinite alternate;
			}
			@keyframes moonAnimate{
			    0% {
					transform-origin:center bottom;
					transform:rotate(0deg);
			    }
			    5% {
					transform-origin:center bottom;
					transform:rotate(-3deg);
			    }
			    10% {
					transform-origin:center bottom;
					transform:rotate(5deg);
			    }
			    20%,100% {
					transform-origin:center bottom;
					transform:rotate(0deg);
			    }
			}

			@-webkit-keyframes moonAnimate{
			    0% {
					transform-origin:center bottom;
					transform:rotate(0deg);
			    }
			    5% {
					transform-origin:center bottom;
					transform:rotate(-3deg);
			    }
			    10% {
					transform-origin:center bottom;
					transform:rotate(5deg);
			    }
			    20%,100% {
					transform-origin:center bottom;
					transform:rotate(0deg);
			    }
			}

		</style>
		<div class="warp-404">
			<div class="animate">
				<img src="/assets/images/error/4.png" class="txt4 left">
				<div class="cloud-wrap">
					<img src="/assets/images/error/cloud3.png" class="cloud3">
					<img src="/assets/images/error/cloud2.png" class="cloud2">
					<img src="/assets/images/error/cloud1.png" class="cloud1">
				</div>
				<div class="moon-wrap">
					<img src="/assets/images/error/eye.png" class="eye">
					<img src="/assets/images/error/moon.png" class="moon">
				</div>
				<img src="/assets/images/error/4.png" class="txt4 right">
			</div>
			<p class="tip" title="Sorry, this page flew to the moon!">Sorry, this page flew to the moon!</p>
			<div class="btn-warp">
				<a href="javascript:history.back()" class="btn-back">返回上一頁</a>
			</div>
		</div>

	</body>
</html>
