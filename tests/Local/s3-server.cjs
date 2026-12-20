const S3rver = require(process.argv[2])
const server = new S3rver({
  address: '127.0.0.1', port: 0, silent: true, directory: process.argv[3]
})
server.run().then(address => {
  process.stdout.write(`http://127.0.0.1:${address.port}\n`)
}).catch(error => {
  console.error(error)
  process.exit(1)
})
process.on('SIGTERM', () => server.close().then(() => process.exit(0)))
