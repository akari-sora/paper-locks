// Loaded into WordPress Playground by prove.sh. Its server listens on every network interface and has no option for it;
// a site that is broken on purpose is for this machine only. Notes the process as well, so that prove.sh can end it.
const net = require('node:net');
const fs = require('node:fs');
const listen = net.Server.prototype.listen;
net.Server.prototype.listen = function (first, ...rest) {
	const port = first && typeof first === 'object' ? first.port : first;
	if (Number(port) === Number(process.env.PAPER_LOCKS_PORT)) {
		if (process.env.PAPER_LOCKS_PID) {
			fs.writeFileSync(process.env.PAPER_LOCKS_PID, String(process.pid));
		}
		return listen.call(this, { port: Number(port), host: '127.0.0.1' }, rest.find((one) => typeof one === 'function'));
	}
	return listen.call(this, first, ...rest);
};
